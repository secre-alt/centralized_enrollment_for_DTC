@extends('adminlte::page')
@include('partials.navbar')

@section('title', 'Choose available subjects')

@section('content_header')
    <div class="dtc-page-header">
        <div>
            <a href="{{ route('portal.enrollment.index') }}" class="dtc-btn dtc-btn-secondary mb-3">&larr; Back to enrollment status</a>
            <h1 class="h4 mb-1">Choose available subjects</h1>
            <p class="mb-0 text-muted">{{ $enrollment->program->name }} · {{ $enrollment->school_year }} · Semester {{ $enrollment->semester }}</p>
        </div>
    </div>
@endsection

@section('content')
<div class="container-fluid">
    @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
    <div class="alert alert-warning" role="status">
        No complete published group could be assigned to your selected load. A full or unavailable subject can be replaced with another subject from your degree program. Changing subjects makes this term's load Irregular. You may also contact the Registrar for help. Do not pay until sections are assigned.
    </div>
    <form method="POST" action="{{ route('portal.enrollment.choose-subjects.save', $enrollment) }}">
        @csrf
        <div class="card">
            <div class="card-header"><strong>Selected subjects and available classes</strong></div>
            <div class="card-body">
                <p class="text-muted">Choose one class for each row. Keep the same subject where a section is available, or choose a different subject to replace it. All choices are checked together for capacity and schedule conflicts when you save.</p>
                @foreach($subjects as $subject)
                    <div class="form-group">
                        <label for="offering-{{ $subject->id }}">{{ $subject->subject_code }} — {{ $subject->subject_name }}</label>
                        <select id="offering-{{ $subject->id }}" name="offerings[{{ $subject->id }}]" class="form-control" required>
                            <option value="">Choose a class</option>
                            @foreach($offerings as $offering)
                                <option value="{{ $offering->id }}" @selected(old('offerings.'.$subject->id) == $offering->id)>
                                    {{ $offering->courseSubject->subject_code }} — {{ $offering->courseSubject->subject_name }}
                                    · Section {{ $offering->section_code }} · {{ $offering->day_pattern }} {{ $offering->time_start }}–{{ $offering->time_end }}
                                    {{ (int) $offering->course_subject_id === (int) $subject->id ? '(same subject)' : '(different subject · Irregular)' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
                @if($offerings->isEmpty())
                    <p class="alert alert-info" role="status">No open classes are recorded for this term. Contact the Registrar to arrange your load.</p>
                @endif
                <p class="text-muted">A listed class may fill before you save. The Registrar will review prerequisite and permitted-load requirements before final approval.</p>
                <div class="form-check mb-3">
                    <input id="confirm-change" name="confirm_change" value="1" type="checkbox" class="form-check-input" required>
                    <label for="confirm-change" class="form-check-label">I reviewed these subjects and sections and understand that a different subject changes this term's load to Irregular.</label>
                </div>
                <button type="submit" class="btn btn-primary" @disabled($offerings->isEmpty())>Save subject choices</button>
            </div>
        </div>
    </form>
</div>
@endsection
