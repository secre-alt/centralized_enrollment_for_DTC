@extends('adminlte::page')
@extends('partials.navbar')
@section('title', 'Entrance examinations')
@section('css')
@foreach(['dtc-filters', 'registrar-workspace', 'record-lists'] as $stylesheet)
<link rel="stylesheet" href="{{ asset('css/'.$stylesheet.'.css') }}?v={{ filemtime(public_path('css/'.$stylesheet.'.css')) }}">
@endforeach
<link rel="stylesheet" href="{{ asset('css/entrance-examination.css') }}?v={{ filemtime(public_path('css/entrance-examination.css')) }}">
@endsection
@section('content_header')
<div class="dtc-page-header dtc-record-header">
    <div><h4 class="mb-0 font-weight-bold u-text">Entrance examinations</h4><p>Manage applicant bookings, attendance and official examination results.</p></div>
    <a href="{{ route('registrar.applications.index') }}" class="btn btn-outline-secondary"><span aria-hidden="true">&larr;</span> Back to applications</a>
</div>
@endsection
@section('content')
<div class="registrar-workspace exam-workspace">
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@include('partials.examination-errors')
@if(!app(\App\Services\AdmissionSettings::class)->enabled())
<div class="alert alert-info">New examination intake is disabled. Existing case requirements remain in effect.
    @role('admin')<a href="{{ route('admin.settings.academic') }}#examination-settings-heading">Manage examination settings</a>@endrole
</div>
@endif
@can('entrance-exams.manage-schedules')
@php($sessionSemester = old('semester', match (\App\Models\Setting::get('current_semester')) { '1st' => 1, '2nd' => 2, default => '' }))
<details class="card mb-4 exam-session-editor" @if(old('form_context') === 'session') open @endif>
    <summary class="card-header d-flex" aria-controls="exam-session-content">
        <span class="exam-session-icon"><i data-lucide="calendar-plus" aria-hidden="true"></i></span>
        <span><span class="exam-session-title">Create examination session</span><span class="exam-summary-hint">Choose who can book, then set the schedule and venue.</span></span>
        <i data-lucide="chevron-down" class="exam-session-chevron" aria-hidden="true"></i>
    </summary>
    <div class="card-body" id="exam-session-content">
    <form id="exam-session-form" method="POST" action="{{ route('staff.examinations.sessions.store') }}">
        @csrf<input type="hidden" name="form_context" value="session">
        <input type="hidden" name="operation_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
        <input type="hidden" name="status" value="published">
        <p class="exam-session-note">All fields are required unless marked optional.</p>
        <fieldset>
            <legend>Academic scope</legend>
            <div class="exam-session-scope">
                <div class="form-group"><label for="exam-year">Academic year</label><input class="form-control" id="exam-year" name="school_year" required pattern="[0-9]{4}-[0-9]{4}" placeholder="2026-2027" value="{{ old('school_year', \App\Models\Setting::get('current_school_year')) }}"></div>
                <div class="form-group"><label for="exam-semester">Semester</label><select class="form-control" id="exam-semester" name="semester" required><option value="">Select semester</option><option value="1" @selected($sessionSemester == 1)>First semester</option><option value="2" @selected($sessionSemester == 2)>Second semester</option></select></div>
                <div class="form-group"><label for="exam-program">Program</label><select class="form-control" id="exam-program" name="program_id" required><option value="">Select a program</option>@foreach($programs as $program)<option value="{{ $program->id }}" @selected(old('program_id') == $program->id)>{{ $program->name }}</option>@endforeach</select></div>
            </div>
        </fieldset>
        <fieldset aria-describedby="exam-session-timezone">
            <legend>Schedule and location</legend>
            <p class="exam-session-hint" id="exam-session-timezone">All times are in Philippine time (Asia/Manila).</p>
            <div class="exam-session-schedule">
                <div class="form-group"><label for="exam-date">Examination date</label><input class="form-control" type="date" id="exam-date" name="date" value="{{ old('date') }}" required></div>
                <div class="form-group"><label for="exam-start">Start time</label><input class="form-control" type="time" id="exam-start" name="start_time" value="{{ old('start_time') }}" required></div>
                <div class="form-group"><label for="exam-end">End time</label><input class="form-control" type="time" id="exam-end" name="end_time" value="{{ old('end_time') }}" required></div>
            </div>
            <div class="exam-session-location">
                <div class="form-group"><label for="exam-venue">Venue</label><input class="form-control" id="exam-venue" name="venue" value="{{ old('venue') }}" maxlength="255" placeholder="e.g. Main building, Room 201" aria-describedby="exam-venue-help" required><small id="exam-venue-help">Use a location applicants can easily find.</small></div>
                <div class="form-group"><label for="exam-capacity">Available seats</label><input class="form-control" type="number" id="exam-capacity" name="capacity" value="{{ old('capacity') }}" min="1" max="10000" aria-describedby="exam-capacity-help" required><small id="exam-capacity-help">Maximum applicants for this session.</small></div>
            </div>
        </fieldset>
        <div class="exam-session-instructions">
            <label for="exam-instructions">Applicant instructions <span class="exam-session-optional">Optional</span></label>
            <textarea class="form-control" id="exam-instructions" name="instructions" rows="2" maxlength="4000" placeholder="What to bring, where to check in, or other examination reminders.">{{ old('instructions') }}</textarea>
        </div>
        <div class="exam-form-footer"><p>Saving makes this session available to eligible applicants in the selected term and program. Booking requests still need Admin or Registrar approval.</p><button class="btn btn-primary" type="submit"><i data-lucide="save" aria-hidden="true"></i>Save session</button></div>
    </form>
    </div>
</details>
@endcan
@php($activeFilterCount = collect(request()->only(['session', 'status', 'program_id', 'from', 'to', 'result_stage']))->filter(fn ($value) => filled($value))->count())
<form method="GET" class="dtc-fl dtc-fl-expanded" aria-label="Search and filter examination bookings">
<div class="dtc-fl-toolbar">
    <div class="dtc-pay-search dtc-fl-search">
        <i data-lucide="search" class="dtc-pay-search-icon" aria-hidden="true"></i>
        <input type="search" name="search" class="dtc-pay-search-input" maxlength="100" value="{{ request('search') }}" placeholder="Search applicant or reference" aria-label="Search applicant or reference">
    </div>
    <button type="button" class="dtc-fl-toggle" data-toggle="collapse" data-target="#examinationFilters" aria-label="Filters" aria-controls="examinationFilters" aria-expanded="{{ $activeFilterCount ? 'true' : 'false' }}"><i data-lucide="sliders-horizontal" aria-hidden="true"></i><span>Filters</span>@if($activeFilterCount)<span class="dtc-fl-count">{{ $activeFilterCount }}</span>@endif</button>
    <button type="submit" class="sr-only">Search bookings</button>
</div>
<div id="examinationFilters" class="collapse {{ $activeFilterCount ? 'show' : '' }}">
<div class="dtc-fl-panel exam-filter-panel"><div class="dtc-fl-field">
    <label for="exam-filter">Examination session</label>
    <select name="session" id="exam-filter" class="form-control"><option value="">All sessions</option>@if($selectedSession && !$sessions->contains('id', $selectedSession->id))<option value="{{ $selectedSession->id }}" selected>{{ $selectedSession->date }} &middot; {{ $selectedSession->venue }}</option>@endif
    @foreach($sessions as $session)<option value="{{ $session->id }}" @selected(request('session') == $session->id)>{{ $session->date }} · {{ $session->venue }}</option>@endforeach</select>
    </div>
    <div class="dtc-fl-field"><label for="exam-status-filter">Booking status</label><select class="form-control" id="exam-status-filter" name="status"><option value="">All statuses</option>@foreach($bookingStatuses as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select></div>
    <div class="dtc-fl-field"><label for="exam-program-filter">Program</label><select class="form-control" id="exam-program-filter" name="program_id"><option value="">All programs</option>@foreach($programs as $program)<option value="{{ $program->id }}" @selected(request('program_id') == $program->id)>{{ $program->name }}</option>@endforeach</select></div>
    <div class="dtc-fl-field"><label for="exam-from-filter">Exam date from</label><input class="form-control" type="date" id="exam-from-filter" name="from" value="{{ request('from') }}"></div>
    <div class="dtc-fl-field"><label for="exam-to-filter">Exam date to</label><input class="form-control" type="date" id="exam-to-filter" name="to" value="{{ request('to') }}"></div>
    <div class="dtc-fl-field"><label for="exam-result-filter">Result stage</label><select class="form-control" id="exam-result-filter" name="result_stage"><option value="">All result stages</option>@foreach($resultStages as $value => $label)<option value="{{ $value }}" @selected(request('result_stage') === $value)>{{ $label }}</option>@endforeach</select></div>
    <div class="dtc-fl-actions u-gap-8"><button class="btn btn-primary" type="submit">Apply filter</button><a class="dtc-fl-clear" href="{{ route('staff.examinations.index') }}">Reset</a></div></div>
</div>
@if(request()->filled('search'))<p class="exam-search-summary">Search: {{ request('search') }} <a class="dtc-fl-clear" href="{{ route('staff.examinations.index', request()->only(['session', 'status', 'program_id', 'from', 'to', 'result_stage'])) }}">Clear search</a></p>@endif
</form>
@if($sessions->hasPages())
<nav class="exam-session-pages" aria-label="Session choices"><p>Session choices {{ $sessions->firstItem() ?? 0 }}&ndash;{{ $sessions->lastItem() ?? 0 }} of {{ $sessions->total() }}</p>{{ $sessions->links() }}</nav>
@endif
<div class="card"><div class="card-header"><h2 class="card-title">Applicant bookings and results</h2></div><div class="dtc-record-results">Showing {{ $bookings->firstItem() ?? 0 }}&ndash;{{ $bookings->lastItem() ?? 0 }} of {{ $bookings->total() }} bookings</div><div class="table-responsive">
<table class="table table-hover mb-0 exam-records"><colgroup><col class="exam-col-identity"><col class="exam-col-detail"><col class="exam-col-status"><col class="exam-col-action"></colgroup><thead><tr><th scope="col">Applicant</th><th scope="col">Appointment</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead><tbody>
@forelse($bookings as $booking)
<tr><td data-label="Applicant"><strong>{{ $booking->admissionCase->application->full_name }}</strong><br><small class="text-muted">{{ $booking->admissionCase->application->reference_no }}</small></td><td data-label="Appointment">{{ $booking->reference }}<br>{{ $booking->session->date }} · {{ substr($booking->session->start_time, 0, 5) }}<br>{{ $booking->session->venue }}</td><td data-label="Status"><x-dtc.status-badge :status="$booking->status" /></td><td data-label="Actions">
    @php($action = ['pending' => 'confirm', 'confirmed' => 'check_in', 'checked_in' => 'complete'][$booking->status] ?? null)
    @if($action && auth()->user()->can($action === 'confirm' ? 'entrance-exams.approve-bookings' : 'entrance-exams.record-attendance'))
    <form method="POST" action="{{ route('staff.examinations.booking', [$booking->id, $action]) }}" id="exam-booking-{{ $booking->id }}">
        @csrf<input type="hidden" name="version" value="{{ $booking->version }}"><input type="hidden" name="operation_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
        <button class="btn btn-sm btn-primary" type="button" data-dtc-confirm data-dtc-confirm-title="{{ ['confirm' => 'Approve examination booking?', 'check_in' => 'Check in applicant?', 'complete' => 'Complete attendance?'][$action] }}" data-dtc-confirm-message="{{ ['confirm' => 'Approve the reserved appointment for {subject}. They may attend at the scheduled time.', 'check_in' => 'Record that {subject} has arrived for the examination.', 'complete' => 'Record completed attendance for {subject}. This does not record or release a passing result.'][$action] }}" data-dtc-confirm-subject="{{ $booking->admissionCase->application->full_name }}" data-dtc-confirm-ok="{{ $action === 'confirm' ? 'Approve' : 'Record' }}" data-dtc-confirm-tone="info" data-dtc-confirm-form="#exam-booking-{{ $booking->id }}">{{ ucfirst(str_replace('_', ' ', $action)) }}</button>
    </form>
    @endif
    @if($attempt = $booking->attempt)
        <p class="mb-2">{{ ucfirst($attempt->outcome) }} · {{ $attempt->revoked_at ? 'Revoked' : ($attempt->released_at ? 'Released' : ($attempt->verified_at ? 'Verified' : 'Draft')) }}</p>
        @php($resultAction = $attempt->revoked_at ? null : ($attempt->released_at ? 'revoke' : ($attempt->verified_at ? 'release' : ($attempt->recorded_at ? 'verify' : 'record'))))
        @if($resultAction && auth()->user()->can('entrance-exams.'.$resultAction.'-results'))
        <details @if(old('form_context') === 'result-'.$attempt->id) open @endif><summary>{{ ucfirst($resultAction) }} result</summary>
        <form method="POST" action="{{ route('staff.examinations.result', [$attempt->id, $resultAction]) }}" id="exam-result-{{ $attempt->id }}">
            @csrf<input type="hidden" name="form_context" value="result-{{ $attempt->id }}"><input type="hidden" name="version" value="{{ $attempt->version }}"><input type="hidden" name="operation_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
            @if($resultAction === 'record')<label for="outcome-{{ $attempt->id }}">Official outcome</label><select id="outcome-{{ $attempt->id }}" name="outcome" class="form-control" required><option value="">Select</option><option value="passed" @selected(old('form_context') === 'result-'.$attempt->id && old('outcome') === 'passed')>Passed</option><option value="failed" @selected(old('form_context') === 'result-'.$attempt->id && old('outcome') === 'failed')>Failed</option></select>@endif
            <label for="reason-{{ $attempt->id }}">Evidence or reason</label><textarea class="form-control mb-2" id="reason-{{ $attempt->id }}" name="reason" required maxlength="2000">{{ old('form_context') === 'result-'.$attempt->id ? old('reason') : '' }}</textarea>
            <button class="btn btn-sm btn-primary" type="button" data-dtc-confirm data-dtc-confirm-title="{{ ucfirst($resultAction) }} examination result?" data-dtc-confirm-message="{{ ['record' => 'Save the official outcome for {subject} as a draft. It remains private until verified and released.', 'verify' => 'Verify the recorded outcome for {subject} against the supplied evidence. It remains private until release.', 'release' => $attempt->outcome === 'passed' ? 'Release the passing result for {subject}. This creates a pending applicant account and schedules activation email delivery.' : 'Release the failed result for {subject}. No applicant account will be created.', 'revoke' => 'Revoke the released result for {subject} with the recorded reason. Unused activation is blocked; financial history is retained.'][$resultAction] }}" data-dtc-confirm-subject="{{ $booking->admissionCase->application->full_name }}" data-dtc-confirm-ok="{{ ucfirst($resultAction) }}" data-dtc-confirm-tone="warning" data-dtc-confirm-form="#exam-result-{{ $attempt->id }}">{{ ucfirst($resultAction) }}</button>
        </form></details>
        @endif
    @endif
</td></tr>
@empty<tr><td colspan="4">No examination bookings match this filter.</td></tr>@endforelse
</tbody></table></div>@if($bookings->hasPages())<div class="card-footer">{{ $bookings->links() }}</div>@endif</div>
<div class="card"><div class="card-header"><h2 class="card-title">Recent email delivery</h2></div><div class="table-responsive"><table class="table mb-0 exam-records"><colgroup><col class="exam-col-identity"><col class="exam-col-detail"><col class="exam-col-status"><col class="exam-col-action"></colgroup><thead><tr><th scope="col">Application</th><th scope="col">Message</th><th scope="col">Status</th><th scope="col">Attempts</th></tr></thead><tbody>
@forelse($deliveries as $delivery)<tr><td data-label="Application">{{ $delivery->reference_no }}</td><td data-label="Message">{{ ucfirst(str_replace('_', ' ', $delivery->kind)) }}</td><td data-label="Status"><x-dtc.status-badge :status="$delivery->status" /></td><td data-label="Attempts">{{ $delivery->attempts }}
    @if($delivery->status === 'exhausted')
        @can('admissions.confirm')
            <form method="POST" action="{{ route('staff.examinations.deliveries.retry', $delivery->id) }}" class="mt-2">@csrf<button class="btn btn-sm btn-outline-primary" type="submit">Retry email</button></form>
        @endcan
    @endif
</td></tr>@empty<tr><td colspan="4">No delivery requests.</td></tr>@endforelse
</tbody></table></div></div>
</div>
@endsection

@section('js')
<script src="{{ asset('js/entrance-examination.js') }}?v={{ filemtime(public_path('js/entrance-examination.js')) }}" defer></script>
@endsection
