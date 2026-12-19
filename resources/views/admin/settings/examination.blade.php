@php
    $examYear = $settings->current_school_year ?? '';
    $examSemester = match ($settings->current_semester ?? '') { '1st' => 1, '2nd' => 2, default => 0 };
    $examPolicy = collect($examSettings['policies'])->first(fn ($policy) => $policy['school_year'] === $examYear && (int) $policy['semester'] === $examSemester) ?? [];
@endphp
<section class="card exam-settings mt-4" aria-labelledby="examination-settings-heading">
    <div class="card-body">
        <header class="exam-settings-header">
            <div class="settings-section-title">
                <div class="settings-section-icon is-primary"><i data-lucide="clipboard-check" aria-hidden="true"></i></div>
                <div>
                    <h3 id="examination-settings-heading">Entrance examinations</h3>
                    <p>Requirements for freshmen and new students.</p>
                </div>
            </div>
            <x-dtc.status-badge :status="$examSettings['enabled'] ? 'Intake enabled' : 'Intake disabled'" :variant="$examSettings['enabled'] ? 'success' : 'neutral'" />
        </header>
        <div class="exam-settings-context">
            <span><strong>{{ $examYear ?: 'No academic year configured' }}</strong> · {{ $settings->current_semester ?? 'No semester configured' }} semester</span>
            <span>Existing applicants keep their saved requirements.</span>
        </div>
        <form id="examination-settings-form" method="POST" action="{{ route('admin.settings.examination.update') }}">
            @csrf @method('PUT')
            <input type="hidden" name="intent" value="save">
            <input type="hidden" name="school_year" value="{{ $examYear }}">
            <input type="hidden" name="semester" value="{{ $examSemester }}">
            <div class="settings-toggle-row exam-settings-intake">
                <div>
                    <h4 id="exam-intake-label">Enable new examination intake</h4>
                    <p id="exam-intake-help">Apply this term's examination requirement to new admission cases.</p>
                </div>
                <input type="hidden" name="enabled" value="0">
                <label class="dtc-toggle" for="exam-intake-enabled">
                    <input type="checkbox" id="exam-intake-enabled" name="enabled" value="1" aria-labelledby="exam-intake-label" aria-describedby="exam-intake-help" @checked(old('enabled', $examSettings['enabled']))>
                    <span class="slider" aria-hidden="true"></span>
                </label>
            </div>
            <fieldset class="exam-settings-section" aria-describedby="exam-programs-help">
                <legend>Programs requiring the examination</legend>
                <p id="exam-programs-help">Select all programs offered to new students before enabling intake. Unselected programs require Registrar review; they are not exempt.</p>
                <div class="exam-settings-programs">
                    @forelse($examPrograms as $program)
                        <label class="exam-settings-program" for="exam-policy-program-{{ $program->id }}">
                            <input type="checkbox" name="program_ids[]" id="exam-policy-program-{{ $program->id }}" value="{{ $program->id }}" @checked(in_array($program->id, old('intent') === 'save' ? old('program_ids', []) : ($examPolicy['program_ids'] ?? [])))>
                            <span>{{ $program->name }}</span>
                        </label>
                    @empty
                        <p>Create a program before configuring examination intake.</p>
                    @endforelse
                </div>
                @error('program_ids')<p class="text-danger" role="alert">{{ $message }}</p>@enderror
            </fieldset>
            <fieldset class="exam-settings-section">
                <legend>Verification and access</legend>
                <div class="exam-settings-fields">
                    <div class="form-group">
                        <label for="exam-distinct-verifier">Recorder and verifier</label>
                        <select class="form-control @error('distinct_verifier') is-invalid @enderror" id="exam-distinct-verifier" name="distinct_verifier" required aria-describedby="exam-verifier-help">
                            <option value="">Select approved rule</option>
                            <option value="1" @selected((string) old('distinct_verifier', isset($examPolicy['distinct_verifier']) ? (int) $examPolicy['distinct_verifier'] : '') === '1')>Must be different people</option>
                            <option value="0" @selected((string) old('distinct_verifier', isset($examPolicy['distinct_verifier']) ? (int) $examPolicy['distinct_verifier'] : '') === '0')>Same person permitted</option>
                        </select>
                        <small class="form-text" id="exam-verifier-help">Who may verify a recorded examination result.</small>
                        @error('distinct_verifier')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                    <div class="form-group">
                        <label for="exam-access-minutes">Access link lifetime <span>(minutes)</span></label>
                        <input class="form-control @error('access_minutes') is-invalid @enderror" type="number" id="exam-access-minutes" name="access_minutes" min="1" max="2147483647" required value="{{ old('access_minutes', $examPolicy['access_minutes'] ?? '') }}" aria-describedby="exam-access-help">
                        <small class="form-text" id="exam-access-help">How long an emailed access link stays valid.</small>
                        @error('access_minutes')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                    <div class="form-group">
                        <label for="exam-session-minutes">Applicant session lifetime <span>(minutes)</span></label>
                        <input class="form-control @error('session_minutes') is-invalid @enderror" type="number" id="exam-session-minutes" name="session_minutes" min="1" max="2147483647" required value="{{ old('session_minutes', $examPolicy['session_minutes'] ?? '') }}" aria-describedby="exam-session-help">
                        <small class="form-text" id="exam-session-help">How long applicants may use an opened session.</small>
                        @error('session_minutes')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                </div>
            </fieldset>
            <footer class="exam-settings-footer">
                <p>Use institution-approved values. Save academic term changes above first. These settings apply to future cases and do not change enrollment opening dates.</p>
                <div class="d-flex flex-wrap u-gap-8">
                    @if($examSettings['enabled'])
                        <button type="submit" form="examination-disable-form" class="btn btn-outline-secondary">Disable new examination intake</button>
                    @endif
                    <button type="submit" class="btn btn-primary">Save examination settings</button>
                </div>
            </footer>
        </form>
        @if($examSettings['enabled'])
            <form id="examination-disable-form" method="POST" action="{{ route('admin.settings.examination.update') }}">
                @csrf @method('PUT')<input type="hidden" name="intent" value="disable">
            </form>
        @endif
    </div>
</section>
