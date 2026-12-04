@php
    $profile = $enrollment->user->studentProfile;
    $canPromote = $profile && $profile->academic_status !== 'alumni' && $enrollment->status === 'approved' && $enrollment->is_paid && $enrollment->user->hasRole('student') && !$enrollment->user->hasRole('alumni');
@endphp
<div class="rg-promotion-review">
    <section class="rg-promotion-identity" aria-labelledby="promotion-student-name">
        <x-dtc.user-avatar :user="$enrollment->user" class="dtc-review-avatar" />
        <div><h2 id="promotion-student-name">{{ $enrollment->user->name }}</h2><p>{{ $profile->student_number ?? 'Student number not recorded' }} · {{ $profile?->program->name ?? 'Official program not recorded' }}</p></div>
    </section>
    @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
    @if(session('error'))<div class="alert alert-danger" role="alert">{{ session('error') }}</div>@endif
    <section class="rg-promotion-decision" aria-labelledby="promotion-review-heading">
        <h2 id="promotion-review-heading">Graduation review</h2>
        <p class="rg-promotion-status">Graduation eligibility: Registrar verification required</p>
        <p>Verify curriculum completion and institutional graduation requirements before promoting this student. An approved, paid enrollment alone does not establish graduation eligibility.</p>
        @if($canPromote)
        <form method="POST" action="{{ route('registrar.students.promote-alumni', $enrollment->user) }}" id="promotion-review-form" data-promotion-form>
            @csrf
            @foreach($candidateFilters as $key => $value)<input type="hidden" name="candidates[{{ $key }}]" value="{{ $value }}">@endforeach
            <div class="rg-promotion-form-row">
                <div class="form-group">
                    <label for="promotion-graduation-year">Graduation year <span aria-hidden="true">*</span></label>
                    <select id="promotion-graduation-year" class="form-control @error('graduation_year') is-invalid @enderror" name="graduation_year" required aria-describedby="promotion-year-help @error('graduation_year') promotion-year-error @enderror" @error('graduation_year') aria-invalid="true" @enderror>
                        <option value="">Select year</option>
                        @for($year = date('Y') + 1; $year >= 1990; $year--)<option value="{{ $year }}" @selected((string)old('graduation_year') === (string)$year)>{{ $year }}</option>@endfor
                    </select>
                    <small id="promotion-year-help">Select the year established by the Registrar's graduation review.</small>
                    @error('graduation_year')<div class="invalid-feedback" id="promotion-year-error">{{ $message }}</div>@enderror
                </div>
                <div class="rg-promotion-actions">
                    <a class="btn btn-outline-secondary" href="{{ $candidateUrl }}" data-candidate-return>Cancel</a>
                    <button type="button" class="btn btn-primary" data-promotion-confirm data-dtc-confirm
                        data-dtc-confirm-title="Promote to alumni?"
                        data-dtc-confirm-message="The graduation year will be recorded for {subject}. Student portal access will change to alumni access."
                        data-dtc-confirm-subject="{{ $enrollment->user->name }}"
                        data-dtc-confirm-ok="Promote" data-dtc-confirm-tone="success" data-dtc-confirm-form="#promotion-review-form">Promote to alumni</button>
                </div>
            </div>
        </form>
        @else
        <p role="status">This enrollment is no longer available for promotion review. Return to candidates to refresh the list.</p>
        @endif
    </section>
    <details class="rg-promotion-evidence">
        <summary>Supporting enrollment details · {{ $subjects->count() }} {{ \Illuminate\Support\Str::plural('subject', $subjects->count()) }}</summary>
        <div class="rg-promotion-evidence-body">
            <p><strong>{{ $enrollment->program->name }}</strong> · AY {{ $enrollment->school_year }} · Semester {{ $enrollment->semester }} · Year {{ $enrollment->year_level }}</p>
            <p>Enrollment {{ $enrollment->status }} · {{ $enrollment->is_paid ? 'Paid' : 'Unpaid' }}</p>
            <p>These subjects belong to this enrollment term. They are not a curriculum-completion assessment.</p>
            <ul>@foreach($subjects as $subject)<li><strong>{{ $subject->subject_code }}</strong> {{ $subject->subject_name }}</li>@endforeach</ul>
            @if($enrollment->status === 'approved' && $enrollment->is_paid)<a class="btn btn-outline-secondary" href="{{ route('registrar.enrollments.cor.show', $enrollment) }}">View COR</a>@endif
        </div>
    </details>
</div>
@push('js')<script src="{{ asset('js/promotion-review.js') }}" defer></script>@endpush
