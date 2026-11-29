@extends('adminlte::page')
@include('partials.navbar')

@section('title', 'Reschedule Appointment')

@section('content_header')
    <div class="dr dr-head dtc-booking-header dtc-advising-header">
        <div>
            <a class="dr-back" href="{{ route('portal.advising.index', ['section' => 'appointments']) }}"><i data-lucide="chevron-left" aria-hidden="true"></i> My appointments</a>
            <h1>Reschedule appointment</h1>
            <p>Choose a new time for your Registrar consultation. Your reference stays the same.</p>
        </div>
    </div>
@endsection

@section('content')
<div class="dr dtc-booking-page dtc-advising-reschedule">
    <div class="card dtc-advising-panel"><div class="card-body">
        <section class="dtc-advising-reschedule-summary" aria-labelledby="current-appointment-title">
            <h2 id="current-appointment-title">{{ $appointment->service?->name }}</h2>
            <p class="dtc-advising-reference">Reference <span>{{ $appointment->reference_number }}</span></p>
            <div class="dtc-advising-reschedule-current">
                <i data-lucide="calendar-days" aria-hidden="true"></i>
                <div><span>Current time</span><strong>{{ \Carbon\Carbon::parse($appointment->slot->date)->format('D, M j, Y') }} &middot; {{ \Carbon\Carbon::parse($appointment->slot->start_time)->format('g:i A') }}&ndash;{{ \Carbon\Carbon::parse($appointment->slot->end_time)->format('g:i A') }}</strong></div>
            </div>
        </section>
        @if($errors->any())
            <div class="dr-alert dr-alert--error" role="alert"><div><strong>Your changes were not saved.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>
        @endif
        <form data-advising-form method="POST" action="{{ route('portal.appointments.update', $appointment) }}">
            @csrf @method('PUT')
            @include('partials.appointment-command', ['lifecycleAppointment' => $appointment])
            @php
                $slotDays = $slots->groupBy(fn ($slot) => \Carbon\Carbon::parse($slot->date)->format('Y-m-d'));
                $selectedSlotId = old('appointment_slot_id', $appointment->appointment_slot_id);
                $selectedSlot = $slots->firstWhere('id', $selectedSlotId);
                $selectedAppointmentDate = $selectedSlot ? \Carbon\Carbon::parse($selectedSlot->date)->format('Y-m-d') : $slotDays->keys()->first();
            @endphp
            <section class="dtc-advising-reschedule-time" aria-labelledby="reschedule-time-title" aria-describedby="reschedule-time-hint @error('appointment_slot_id') reschedule-slot-error @enderror">
                <h2 class="dr-sec-title" id="reschedule-time-title">Choose a date and time</h2>
                <p id="reschedule-time-hint" class="dr-sec-hint">Choose a day, then select a time. All times are Philippine time (Asia/Manila).</p>
                @include('partials.advising-slot-picker', ['currentSlotId' => $appointment->appointment_slot_id])
                @error('appointment_slot_id')<p class="dr-field-error" id="reschedule-slot-error">{{ $message }}</p>@enderror
            </section>
            <div class="form-group">
                <label for="reschedule-purpose">Purpose <span class="dtc-advising-optional">(optional)</span></label>
                <p id="reschedule-purpose-hint" class="dtc-advising-reschedule-hint">Update what you need help with, or keep your existing purpose. Up to 500 characters.</p>
                <textarea id="reschedule-purpose" name="purpose" class="form-control @error('purpose') is-invalid @enderror" aria-describedby="reschedule-purpose-hint @error('purpose') reschedule-purpose-error @enderror" @error('purpose') aria-invalid="true" @enderror maxlength="500" rows="3">{{ old('purpose', $appointment->purpose) }}</textarea>
                @error('purpose')<div class="invalid-feedback" id="reschedule-purpose-error">{{ $message }}</div>@enderror
            </div>
            <div class="dtc-advising-reschedule-actions"><button class="dr-btn dr-btn--primary" type="submit">Save new time</button><a class="dr-btn dr-btn--ghost" href="{{ route('portal.advising.index', ['section' => 'appointments']) }}">Keep current time</a></div>
        </form>
    </div></div>
</div>
@endsection

@section('css')
    <link rel="stylesheet" href="{{ asset('css/document-request-flow.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pickup-picker.css') }}?v={{ filemtime(public_path('css/pickup-picker.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/booking-create.css') }}">
    <link rel="stylesheet" href="{{ asset('css/advising-appointments.css') }}?v={{ filemtime(public_path('css/advising-appointments.css')) }}">
@endsection

@section('js')
    <script src="{{ asset('js/advising-appointments.js') }}?v={{ filemtime(public_path('js/advising-appointments.js')) }}" defer></script>
@endsection
