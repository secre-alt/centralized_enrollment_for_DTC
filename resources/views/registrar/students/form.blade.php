@extends('adminlte::page')
@include('partials.navbar')
@section('title', $record->exists ? 'Edit Academic Record' : 'Add Academic Record')
@section('content_header')
@php
    $recordName = trim(implode(' ', array_filter([$record->first_name, $record->middle_name, $record->last_name, $record->suffix]))) ?: ($record->user->name ?? 'Academic record');
@endphp
<div class="ar-page-heading academic-record-form-heading">
    <div><h1>{{ $record->exists ? 'Edit academic record' : 'Add academic record' }}</h1><p>{{ $record->exists ? $recordName.' · '.$record->student_number : 'Save the academic record first. Portal access can be set up separately.' }}</p></div>
    <a class="btn btn-outline-secondary" href="{{ $record->exists ? route('registrar.students.show', $record) : route('registrar.students.index', ['type' => $type]) }}">{{ $record->exists ? 'Back to record' : 'Back to records' }}</a>
</div>
@endsection
@push('css')
<link rel="stylesheet" href="{{ asset('css/registrar-workspace.css') }}">
<link rel="stylesheet" href="{{ asset('css/academic-record-form.css') }}">
@endpush
@section('content')
@php
    $status = $record->user_id ? $record->academic_status : old('academic_status', $record->academic_status ?: ($type === 'alumni' ? 'alumni' : 'active'));
    $recordType = $record->user_id ? ($status === 'alumni' ? 'alumni' : 'students') : old('record_type', $status === 'alumni' ? 'alumni' : 'students');
    $alumni = $recordType === 'alumni';
    $enrollmentYear = $record->user_id && $record->enrolled_ay ? $record->enrolled_ay : old('enrolled_ay', $record->enrolled_ay);
@endphp
<div class="registrar-workspace academic-record-form-page">
<form method="POST" action="{{ $record->exists ? route('registrar.students.update', $record) : route('registrar.students.store') }}" data-academic-record-form>
    @csrf
    @if($record->exists) @method('PUT') @endif
    @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
    <section class="card"><div class="card-body">
        <fieldset class="record-type-picker">
            <legend>Record type</legend>
            <div class="record-type-options">
                <label><input type="radio" name="record_type" value="students" @checked(!$alumni) @disabled($record->user_id)><span><strong>Student</strong><small>Currently studying or inactive.</small></span></label>
                <label><input type="radio" name="record_type" value="alumni" @checked($alumni) @disabled($record->user_id)><span><strong>Alumni</strong><small>Completed their studies.</small></span></label>
            </div>
            @if($record->user_id)<p class="record-form-help">Portal-linked records use the student-to-alumni promotion workflow to change status.</p>@endif
        </fieldset>
    </div></section>
    <section class="card"><div class="card-body">
        <h2>Personal details</h2>
        @if($record->user_id)<p class="record-form-help record-identity-help">Academic names are separate from the portal account name. Missing name parts use the latest approved application when available; verify them before saving. Unrecorded legacy name parts may remain blank.</p>@endif
        <div class="record-field-grid">
            @foreach([['student_number','Student ID no.',true],['first_name','First name',true],['middle_name','Middle name',false],['last_name','Last name',true],['suffix','Suffix',false],['email','Contact email',false]] as [$field,$label,$required])
                @php
                    if (in_array($field, ['first_name', 'last_name']) && $record->user_id && !$record->$field) $required = false;
                    $readOnly = ($field === 'student_number' && $record->exists) || ($field === 'email' && $record->user_id);
                    $fieldValue = $readOnly ? $record->$field : old($field, $nameDefaults[$field] ?? $record->$field);
                @endphp
                <div class="form-group">
                    <label for="{{ $field }}">{{ $label }} @if($required)<span class="record-required" aria-hidden="true">*</span>@endif</label>
                    <input id="{{ $field }}" name="{{ $field }}" type="{{ $field === 'email' ? 'email' : 'text' }}" class="form-control @error($field) is-invalid @enderror" value="{{ $fieldValue }}" maxlength="{{ $field === 'student_number' ? 50 : ($field === 'suffix' ? 30 : ($field === 'email' ? 255 : 100)) }}" @if($required)required @endif @if($field === 'student_number' && $record->exists)readonly aria-describedby="number-help" @endif @if($field === 'email' && $record->user_id)readonly aria-describedby="linked-email-help" @endif>
                    @if($field === 'student_number' && $record->exists)<small id="number-help" class="record-form-help">Student numbers cannot be changed.</small>@endif
                    @if($field === 'email')<small id="linked-email-help" class="record-form-help">{{ $record->user_id ? 'Academic contact email is read-only here. Portal email: '.$record->user->email.'. Use the protected account process for email changes.' : 'Needed if you send a portal invitation later.' }}</small>@endif
                    @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            @endforeach
        </div>
    </div></section>
    <section class="card"><div class="card-body">
        <h2>Academic details</h2>
        <div class="record-field-grid">
            <div class="form-group">
                <label for="program_id">Program</label>
                <select id="program_id" name="program_id" class="form-control @error('program_id') is-invalid @enderror"><option value="">Not recorded</option>@foreach($programs as $program)<option value="{{ $program->id }}" @selected(old('program_id', $record->program_id) == $program->id)>{{ $program->name }}</option>@endforeach</select>
                @error('program_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="form-group">
                <label for="academic_status">Academic status</label>
                @if($record->user_id)<input type="hidden" name="academic_status" value="{{ $record->academic_status }}">@endif
                <select id="academic_status" name="academic_status" class="form-control @error('academic_status') is-invalid @enderror" @if($record->user_id) disabled aria-describedby="linked-status-help" @endif>
                    @foreach(['active'=>'Active student','inactive'=>'Inactive student','alumni'=>'Alumni'] as $value=>$label)<option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>@endforeach
                </select>
                @if($record->user_id)<small id="linked-status-help" class="record-form-help">Account-linked status is read-only here. Use the promotion workflow for graduation.</small>@endif
                @error('academic_status')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <fieldset class="record-field-wide record-conditional-fields" data-student-fields @if($alumni) hidden disabled @endif>
                <div class="record-field-grid">
                    <div class="form-group">
                        <label for="year_level">{{ $record->user_id ? 'Profile year level' : 'Year level' }}</label>
                        <input type="number" min="1" max="{{ \App\Models\StudentProfile::MAX_YEAR_LEVEL }}" step="1" inputmode="numeric" id="year_level" name="year_level" class="form-control @error('year_level') is-invalid @enderror" value="{{ old('year_level', $record->year_level) }}" aria-describedby="year-level-help @error('year_level') year-level-error @enderror">
                        <small id="year-level-help" class="record-form-help">Enter a whole number from 1 to {{ \App\Models\StudentProfile::MAX_YEAR_LEVEL }}. Leave blank if it is not recorded.</small>
                        @if($record->user_id)<small class="record-form-help">This edits the profile only. The record overview uses the current enrollment year level when available.</small>@endif
                        @error('year_level')<div class="record-field-error" id="year-level-error" role="alert">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group"><label for="enrolled_ay">Original enrollment school year</label><input id="enrolled_ay" name="enrolled_ay" class="form-control" placeholder="YYYY-YYYY" pattern="[0-9]{4}-[0-9]{4}" maxlength="9" value="{{ $enrollmentYear }}" @if($record->user_id && $record->enrolled_ay) readonly @endif aria-describedby="school-year-help"><small id="school-year-help" class="record-form-help">{{ $record->user_id && $record->enrolled_ay ? 'The recorded original enrollment year is read-only.' : 'The first enrollment school year, not the currently configured term.' }}</small>@error('enrolled_ay')<div class="record-field-error">{{ $message }}</div>@enderror</div>
                </div>
            </fieldset>
            <fieldset class="record-field-wide record-conditional-fields" data-alumni-fields @unless($alumni) hidden disabled @endunless>
                <legend>Graduation details <span>(if recorded)</span></legend>
                <div class="record-field-grid">
                    <div class="form-group"><label for="graduation_year">Graduation year</label><input type="number" min="1900" max="{{ date('Y') + 1 }}" id="graduation_year" name="graduation_year" class="form-control" value="{{ old('graduation_year', $record->graduation_year) }}">@error('graduation_year')<div class="record-field-error">{{ $message }}</div>@enderror</div>
                    <div class="form-group"><label for="graduation_date">Graduation date</label><input type="date" id="graduation_date" name="graduation_date" class="form-control" value="{{ old('graduation_date', optional($record->graduation_date)->format('Y-m-d')) }}">@error('graduation_date')<div class="record-field-error">{{ $message }}</div>@enderror</div>
                </div>
            </fieldset>
        </div>
    </div></section>
    <div class="record-form-actions">
        <a class="btn btn-outline-secondary" @unless($record->exists) data-record-cancel @endunless href="{{ $record->exists ? route('registrar.students.show', $record) : route('registrar.students.index', ['type' => $recordType]) }}">Cancel</a>
        <button type="submit" class="btn btn-primary" data-loading-text="Saving…">{{ $record->exists ? 'Save changes' : 'Save record' }}</button>
    </div>
</form>
</div>
@endsection
@push('js')<script src="{{ asset('js/academic-record-form.js') }}" defer></script>@endpush
