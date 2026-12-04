@extends('adminlte::page')
@include('partials.navbar')

@section('title', 'Propose subject replacements')

@section('css')
    @parent
    <style>
        .replacement-page .card-body { padding: var(--dtc-panel-padding, 24px); }
        .replacement-toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; padding: 16px; background: var(--dtc-surface-soft); border-radius: 8px; }
        .replacement-row { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.4fr); gap: 24px; padding: 24px 0; border-bottom: 1px solid var(--dtc-border); }
        .replacement-row > *, .replacement-row .custom-control { min-width: 0; }
        .replacement-row label { overflow-wrap: anywhere; }
        .replacement-row .custom-control-label { display: block; padding-block: 4px; }
        .replacement-row .custom-control-label strong, .replacement-row .custom-control-label span { display: block; }
        .replacement-row .form-control { width: 100%; min-width: 0; min-height: 44px; text-overflow: ellipsis; }
        .replacement-state, .replacement-detail { margin: 8px 0 0; font-size: 14px; line-height: 1.5; color: var(--dtc-text-secondary); overflow-wrap: anywhere; }
        .replacement-row[data-state="ready"] .replacement-state { color: var(--dtc-primary); }
        .replacement-page .custom-control-input:checked ~ .custom-control-label::before { background-color: var(--dtc-primary); border-color: var(--dtc-primary); }
        .replacement-page .custom-control-input:indeterminate ~ .custom-control-label::before { background-color: var(--dtc-primary); border-color: var(--dtc-primary); }
        .replacement-review { padding-top: 24px; }
        .replacement-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 16px; margin-top: 24px; }
        .replacement-actions p { margin: 0; }
        @media (max-width: 767px) {
            .replacement-row { grid-template-columns: minmax(0, 1fr); gap: 16px; }
            .replacement-actions { align-items: stretch; flex-direction: column; }
        }
    </style>
@endsection

@section('content_header')
    <div class="dtc-page-header">
        <div>
            <a href="{{ route('portal.enrollment.index') }}" class="dtc-btn dtc-btn-secondary mb-3">&larr; Back to enrollment status</a>
            <h1 class="h4 mb-1">Propose subject replacements</h1>
            <p class="mb-0 text-muted">{{ $enrollment->program->name }} · {{ $enrollment->school_year }} · Semester {{ $enrollment->semester }}</p>
        </div>
    </div>
@endsection

@section('content')
<div class="container-fluid replacement-page">
    @if(session('info'))<div class="alert alert-info" role="status">{{ session('info') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
    <div class="alert alert-info" role="status">
        <strong>No additional payment needed.</strong> Your verified payment stays with this enrollment. The Registrar will review your choices and confirm with the Cashier that no refund was issued before applying them.
    </div>
    <form method="POST" action="{{ route('portal.enrollment.rejected-subjects.save', $enrollment) }}">
        @csrf
        <div class="card">
            <div class="card-header"><h2 class="card-title">1. Choose replacement sections</h2></div>
            <div class="card-body">
                <p class="text-muted">Select the subjects you need to replace. If only one section is available, it is chosen automatically; otherwise, choose a section. Unselected subjects stay unchanged.</p>
                <div class="replacement-toolbar mb-3">
                    <div class="custom-control custom-checkbox">
                        <input class="custom-control-input" type="checkbox" id="select-all-subjects" aria-describedby="subject-selection-count subject-selection-help">
                        <label class="custom-control-label font-weight-normal" for="select-all-subjects">Select all available subjects</label>
                    </div>
                    <div class="small"><span id="subject-selection-count" class="text-muted" role="status"></span><br><strong id="subject-ready-count" role="status" aria-live="polite"></strong></div>
                </div>
                <p id="subject-selection-help" class="small text-muted">Only subjects with available replacements can be selected. Equivalent subjects require recorded Registrar approval. All choices are checked together for seat availability and schedule conflicts when submitted.</p>
                @foreach($subjects as $subject)
                    <div class="replacement-row" data-replacement-row>
                        <div>
                        <div class="custom-control custom-checkbox mb-2">
                            <input class="custom-control-input" type="checkbox" id="affected-{{ $subject->id }}"
                                   name="affected_subject_ids[]" value="{{ $subject->id }}" data-subject-replacement-toggle="{{ $subject->id }}"
                                   @disabled(($offerings[$subject->id] ?? collect())->isEmpty())
                                   @checked(in_array($subject->id, old('affected_subject_ids', [])))>
                            <label class="custom-control-label font-weight-normal" for="affected-{{ $subject->id }}">
                                <strong>{{ $subject->subject_code }}</strong><span>{{ $subject->subject_name }}</span>
                            </label>
                        </div>
                        <p class="replacement-state" data-replacement-state></p>
                        </div>
                        <div>
                        <label class="font-weight-normal" for="replacement-{{ $subject->id }}">Replacement section</label>
                        <select class="form-control" id="replacement-{{ $subject->id }}" name="replacements[{{ $subject->id }}]"
                                data-subject-replacement-select="{{ $subject->id }}" aria-describedby="replacement-detail-{{ $subject->id }}" disabled>
                            <option value="">Choose a replacement section</option>
                            @foreach($offerings[$subject->id] ?? [] as $offering)
                                <option value="{{ $offering->id }}"
                                        data-detail="{{ $offering->replacementEquivalency ? 'Approved equivalent: '.$offering->courseSubject->subject_code.' — '.$offering->courseSubject->subject_name : 'Same curriculum subject' }} · {{ $offering->replacement_requires_irregular ? 'Irregular load treatment' : 'Regular load treatment' }} (subject to Registrar review)."
                                        @selected(old('replacements.'.$subject->id) == $offering->id)>
                                    {{ $offering->section_code }} · {{ $offering->day_pattern }} {{ substr($offering->time_start, 0, 5) }}–{{ substr($offering->time_end, 0, 5) }}@if($offering->replacementEquivalency) · {{ $offering->courseSubject->subject_code }} (equivalent)@endif
                                </option>
                            @endforeach
                        </select>
                        <p id="replacement-detail-{{ $subject->id }}" class="replacement-detail" data-replacement-detail></p>
                        @if(($offerings[$subject->id] ?? collect())->isEmpty())
                            <small class="form-text text-muted">No available same-subject section or approved equivalent is currently recorded.</small>
                        @endif
                        @error('replacements.'.$subject->id)<p class="text-danger small mt-2" role="alert">{{ $message }}</p>@enderror
                        </div>
                    </div>
                @endforeach
                <div class="form-group replacement-review">
                    <h2 class="h5 mb-3">2. Explain and confirm</h2>
                    <label class="font-weight-normal" for="proposal-reason">Reason for these replacements</label>
                    <textarea class="form-control" id="proposal-reason" name="reason" rows="3" minlength="10" maxlength="2000" aria-describedby="proposal-reason-help" required>{{ old('reason') }}</textarea>
                    <small id="proposal-reason-help" class="form-text text-muted">Explain how these sections resolve your unavailable subjects. Use at least 10 characters.</small>
                </div>
                <div class="custom-control custom-checkbox mb-3">
                    <input class="custom-control-input" type="checkbox" id="confirm-choices" name="confirm_choices" value="1" required>
                    <label class="custom-control-label font-weight-normal" for="confirm-choices">I understand these are proposed choices and my paid enrollment will not change until staff review them.</label>
                </div>
                @if($unpaidResubmissions->isNotEmpty())
                    <div class="custom-control custom-checkbox mb-3">
                        <input class="custom-control-input" type="checkbox" id="confirm-supersede" name="confirm_supersede" value="1" required @checked(old('confirm_supersede'))>
                        <label class="custom-control-label font-weight-normal" for="confirm-supersede">Use my existing paid enrollment #{{ $enrollment->id }} and supersede unpaid request(s) #{{ $unpaidResubmissions->pluck('id')->implode(', #') }}. Those requests will stay in my history.</label>
                    </div>
                @endif
                <div class="replacement-actions">
                    <button type="submit" class="dtc-btn dtc-btn-primary">Submit choices for review</button>
                    <p class="small text-muted">Your enrollment changes only after staff review.</p>
                </div>
            </div>
        </div>
    </form>
</div>
<script>
const subjectToggles = Array.from(document.querySelectorAll('[data-subject-replacement-toggle]'));
const availableSubjectToggles = subjectToggles.filter((checkbox) => !checkbox.disabled);
const selectAllSubjects = document.getElementById('select-all-subjects');
const selectionCount = document.getElementById('subject-selection-count');
const syncSelection = () => {
    const selected = availableSubjectToggles.filter((checkbox) => checkbox.checked).length;
    selectAllSubjects.disabled = availableSubjectToggles.length === 0;
    selectAllSubjects.checked = selected > 0 && selected === availableSubjectToggles.length;
    selectAllSubjects.indeterminate = selected > 0 && selected < availableSubjectToggles.length;
    selectionCount.textContent = `${selected} of ${availableSubjectToggles.length} available subjects selected`;
    const ready = availableSubjectToggles.filter((checkbox) => checkbox.checked && document.querySelector(`[data-subject-replacement-select="${checkbox.value}"]`).value).length;
    const readyCount = document.getElementById('subject-ready-count');
    if (readyCount) readyCount.textContent = selected ? `${ready} of ${selected} replacement sections chosen` : 'Select a subject to get started';
};
subjectToggles.forEach((checkbox) => {
    const select = document.querySelector(`[data-subject-replacement-select="${checkbox.value}"]`);
    const sync = () => {
        select.disabled = checkbox.disabled || !checkbox.checked;
        select.required = !select.disabled;
        if (select.disabled) select.value = '';
        if (!select.disabled && !select.value) {
            const options = Array.from(select.options).filter((option) => option.value && !option.disabled);
            if (options.length === 1) select.value = options[0].value;
        }
        const row = checkbox.closest('[data-replacement-row]');
        if (row) {
            const ready = !select.disabled && !!select.value;
            row.dataset.state = ready ? 'ready' : 'incomplete';
            row.querySelector('[data-replacement-state]').textContent = checkbox.disabled ? 'No sections available' : !checkbox.checked ? 'Not selected · stays unchanged' : ready ? 'Section chosen' : 'Choose a section';
            row.querySelector('[data-replacement-detail]').textContent = checkbox.disabled ? 'Contact the Registrar for help with this subject.' : ready ? select.selectedOptions[0].dataset.detail : !select.disabled ? 'Choose a section to see its approved load treatment.' : 'Select this subject to view replacement sections.';
        }
        syncSelection();
    };
    checkbox.addEventListener('change', sync);
    select.addEventListener('change', sync);
    sync();
});
selectAllSubjects.addEventListener('change', () => {
    availableSubjectToggles.forEach((checkbox) => {
        checkbox.checked = selectAllSubjects.checked;
    });
    availableSubjectToggles.forEach((checkbox) => checkbox.dispatchEvent(new Event('change')));
});
syncSelection();
</script>
@endsection
