@extends('adminlte::page')
@include('partials.navbar')

@section('title', request()->query('section') === 'appointments' ? 'My Appointments' : 'Book an Appointment')

@section('content_header')
    <div class="dr dr-head dtc-page-header dtc-record-header dtc-booking-header dtc-advising-header @if(request()->query('section') === 'appointments') dtc-advising-header--history @endif">
        <div>
            @if(request()->query('section') === 'appointments')
                <h1>My appointments</h1>
                <p>Review your Registrar consultation requests and appointment history.</p>
            @else
                <a href="{{ route('portal.advising.index', ['section' => 'appointments']) }}" class="dr-back"><i data-lucide="chevron-left" aria-hidden="true"></i> My appointments</a>
                <h1>Book an appointment</h1>
                <p>Choose a Registrar service and an available time. Consultations do not require payment.</p>
            @endif
        </div>
        @if(request()->query('section') === 'appointments' && $appointments->isNotEmpty())
            <a href="{{ route('portal.advising.index', ['section' => 'booking']) }}" class="dr-btn dr-btn--primary dtc-advising-history-book"><i data-lucide="plus" aria-hidden="true"></i>Book an appointment</a>
        @endif
    </div>
@endsection

@section('content')
<div class="dr dr-create dtc-record-history dtc-booking-page dtc-advising-page @if(request()->query('section') === 'appointments') dtc-advising-page--history @endif">
    @if(request()->query('section') !== 'appointments')
        @if(session('success'))
            <div class="dr-alert dr-alert--ok" role="status"><i data-lucide="circle-check" aria-hidden="true"></i>{{ session('success') }}</div>
        @endif

        <div class="dr-grid">
            <div class="dr-form">
                @if($errors->any())
                    <div class="dr-alert dr-alert--error" role="alert">
                        <div><strong>Please review your appointment request.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                    </div>
                @endif

                @if($services->isEmpty())
                    <section class="dr-sheet dr-sec" aria-labelledby="advising-services-title">
                        <h2 class="dr-sec-title" id="advising-services-title">No appointment services available</h2>
                        <p class="dr-sec-hint">Contact the Registrar if you need help arranging a consultation.</p>
                        <p class="dtc-advising-walk-in">Ready document pickup is walk-in. No appointment is needed to claim documents.</p>
                    </section>
                @else
                    @if($slots->isNotEmpty())
                        <ol class="dr-steps dtc-advising-steps" aria-label="Appointment request steps">
                            <li class="is-current" aria-current="step"><button type="button" data-appointment-step-target="0"><span class="dr-steps-dot">1</span><span class="dr-steps-name">Appointment</span></button></li>
                            <li><button type="button" data-appointment-step-target="1" disabled><span class="dr-steps-dot">2</span><span class="dr-steps-name">Choose time and date</span></button></li>
                            <li><button type="button" data-appointment-step-target="2" disabled><span class="dr-steps-dot">3</span><span class="dr-steps-name">Purpose (optional)</span></button></li>
                        </ol>
                    @endif

                    <form method="POST" action="{{ route('portal.advising.store') }}" class="dr-sheet dtc-advising-form" id="advising-booking-form" data-start-step="{{ $errors->has('purpose') ? 2 : ($errors->has('appointment_slot_id') ? 1 : 0) }}">
                        @csrf
                        @include('partials.appointment-command')

                        <section class="dr-sec" aria-labelledby="advising-services-title" @if($slots->isNotEmpty()) data-appointment-stage="0" @endif>
                            <h2 class="dr-sec-title" id="advising-services-title">Choose a consultation service</h2>
                            <p class="dr-sec-hint">Select the topic that best matches what you need help with.</p>
                            <div class="dr-opts dtc-advising-services" role="radiogroup" aria-label="Appointment service">
                                @foreach($services as $service)
                                    <label class="dr-opt dr-opt--stack">
                                        <input class="dr-opt-input dr-visually-hidden" type="radio" name="appointment_service_id" value="{{ $service->id }}" @checked((string) old('appointment_service_id') === (string) $service->id) required>
                                        <span class="dr-opt-mark" aria-hidden="true"></span>
                                        <span class="dr-opt-text">
                                            <span class="dr-opt-name">{{ $service->name }}</span>
                                            @if($service->description)<span class="dr-opt-desc">{{ $service->description }}</span>@endif
                                            @if($service->instructions)<span class="dr-opt-desc">{{ $service->instructions }}</span>@endif
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            <p class="dtc-advising-walk-in">Ready document pickup is walk-in. No appointment is needed to claim documents.</p>
                        </section>

                        @if($slots->isNotEmpty())
                            @php
                                $slotDays = $slots->groupBy(fn ($slot) => \Carbon\Carbon::parse($slot->date)->format('Y-m-d'));
                                $selectedAppointmentSlot = $slots->firstWhere('id', old('appointment_slot_id'));
                                $selectedAppointmentDate = old('appointment_date', $selectedAppointmentSlot?->date ?? $slots->first()->date);
                            @endphp
                            <section class="dr-sec" aria-labelledby="advising-time-title" data-appointment-stage="1">
                                <h2 class="dr-sec-title" id="advising-time-title">Choose a date and time</h2>
                                <p class="dr-sec-hint">Choose a day, then select an open time. Times are shown in Philippine time.</p>
                                @include('partials.advising-slot-picker', ['selectedSlotId' => old('appointment_slot_id')])
                            </section>

                            <section class="dr-sec" aria-labelledby="advising-purpose-title" data-appointment-stage="2">
                                <h2 class="dr-sec-title" id="advising-purpose-title">Purpose (optional)</h2>
                                <p class="dr-sec-hint">Share a short summary to help the Registrar prepare for your consultation.</p>
                                <div class="dr-field">
                                    <label class="dr-label" for="advising-purpose">Your question or concern <span class="dr-optional">Optional</span></label>
                                    <textarea class="dr-textarea" id="advising-purpose" name="purpose" maxlength="500" rows="3" aria-describedby="advising-purpose-help">{{ old('purpose') }}</textarea>
                                    <small class="dr-help" id="advising-purpose-help">Do not include sensitive personal information. Bring relevant school records to the consultation.</small>
                                </div>
                            </section>
                        @else
                            <section class="dr-sec" aria-labelledby="advising-time-title">
                                <div class="dtc-advising-empty" role="status"><i data-lucide="calendar-clock" aria-hidden="true"></i><div><h2 class="dr-sec-title" id="advising-time-title">No open advising times</h2><p>There are no available times right now. Please check again later or contact the Registrar.</p></div></div>
                            </section>
                        @endif
                    </form>
                @endif
            </div>

            <aside class="dr-aside" aria-label="Appointment information">
                <section class="dr-slip">
                    <div class="dr-slip-body">
                        <h2 class="dr-slip-title">Appointment details</h2>
                        <dl class="dr-slip-rows">
                            <div class="dr-slip-row"><dt>Payment</dt><dd>No payment required</dd></div>
                            <div class="dr-slip-row"><dt>Confirmation</dt><dd>Some services require Registrar confirmation</dd></div>
                            <div class="dr-slip-row"><dt>Document pickup</dt><dd>Walk-in; no appointment needed</dd></div>
                        </dl>
                    </div>
                    <div class="dr-slip-tear" aria-hidden="true"></div>
                    <div class="dr-slip-foot">
                        @if($services->isNotEmpty() && $slots->isNotEmpty())
                            <button class="dr-btn dr-btn--gold" type="button" data-appointment-next hidden>Next: Choose time and date</button>
                            <button class="dr-slip-back" type="button" data-appointment-back hidden>Back</button>
                            <button class="dr-btn dr-btn--gold" type="submit" form="advising-booking-form" data-appointment-submit>Request appointment</button>
                        @else
                            <button class="dr-btn dr-btn--gold" type="button" disabled>No times available</button>
                        @endif
                        <p class="dr-slip-note">Your request will appear under My appointments. Check its status there after submitting.</p>
                    </div>
                </section>
                <details class="dr-next" open>
                    <summary>What happens next</summary>
                    <ol class="dr-next-list">
                        <li><strong>Submit your request.</strong> Choose a service, time, and brief concern.</li>
                        <li><strong>Wait for confirmation.</strong> The Registrar will review services that require approval.</li>
                        <li><strong>Attend your consultation.</strong> Bring relevant school records.</li>
                    </ol>
                </details>
            </aside>
        </div>
    @else
        <section class="dtc-advising-history" id="appointments-history" tabindex="-1" aria-label="My appointments">
            @if(session('success'))<div class="dr-alert dr-alert--ok" role="status"><i data-lucide="circle-check" aria-hidden="true"></i>{{ session('success') }}</div>@endif
            @if(session('error'))<div class="dr-alert dr-alert--error" role="alert">{{ session('error') }}</div>@endif
            @if($errors->any())<div class="dr-alert dr-alert--error" role="alert">{{ $errors->first() }}</div>@endif
            <p class="dtc-advising-history-count dtc-record-count">{{ $appointments->count() }} matching {{ \Illuminate\Support\Str::plural('appointment', $appointments->count()) }}</p>
            @forelse($appointments as $appointment)
                <article class="card dtc-advising-appointment">
                    <div class="card-body">
                        <div class="dtc-advising-appointment-main">
                            <div class="dtc-advising-appointment-heading">
                                <h2>{{ $appointment->service?->name ?? 'Historical appointment' }}</h2>
                                <x-dtc.status-badge :status="$appointment->status" />
                            </div>
                            @if($appointment->slot)
                                <p class="dtc-advising-when"><i data-lucide="calendar-clock" aria-hidden="true"></i><time datetime="{{ $appointment->slot->date }}T{{ $appointment->slot->start_time }}">{{ \Carbon\Carbon::parse($appointment->slot->date)->format('D, M j, Y') }} <span aria-hidden="true">at</span> {{ \Carbon\Carbon::parse($appointment->slot->start_time)->format('g:i A') }}–{{ \Carbon\Carbon::parse($appointment->slot->end_time)->format('g:i A') }}</time></p>
                            @else
                                <p class="dtc-advising-when">Schedule unavailable</p>
                            @endif
                            <p class="dtc-advising-reference">Reference <span>{{ $appointment->reference_number ?? 'Historical record' }}</span></p>
                            @if($appointment->purpose)<p class="dtc-advising-purpose"><strong>Purpose</strong> {{ $appointment->purpose }}</p>@endif
                            @if($appointment->rejection_reason)<p class="dtc-advising-reason"><strong>Rejection reason</strong> {{ $appointment->rejection_reason }}</p>@endif
                            @if($appointment->cancellation_reason)<p class="dtc-advising-reason"><strong>Cancellation reason</strong> {{ $appointment->cancellation_reason }}</p>@endif
                        </div>
                            <div class="dtc-advising-appointment-actions">
                                <a class="dr-btn dr-btn--ghost dr-btn--sm" href="{{ route('portal.appointments.pdf', $appointment) }}">Download booking PDF</a>
                        @if($appointment->appointment_service_id && in_array($appointment->status, ['pending', 'confirmed'], true) && $appointment->slot && !$appointment->scheduleHasPassed())
                                @if($appointment->slot && !$appointment->scheduleHasPassed())
                                    <a class="dr-btn dr-btn--ghost dr-btn--sm" href="{{ route('portal.appointments.edit', $appointment) }}">Reschedule</a>
                                @endif
                                <form method="POST" id="advising-cancel-{{ $appointment->id }}" action="{{ route('portal.appointments.cancel', $appointment) }}">
                                    @csrf
                                    @include('partials.appointment-command', ['lifecycleAppointment' => $appointment])
                                    <button type="button" class="dr-btn dr-btn--danger dr-btn--sm" data-dtc-confirm data-dtc-confirm-title="Cancel appointment?" data-dtc-confirm-message="Your appointment will be cancelled and its slot released." data-dtc-confirm-ok="Cancel appointment" data-dtc-confirm-cancel="Keep appointment" data-dtc-confirm-tone="danger" data-dtc-confirm-form="#advising-cancel-{{ $appointment->id }}" id="advising-cancel-button-{{ $appointment->id }}">Cancel appointment</button>
                                </form>
                        @endif
                            </div>
                    </div>
                </article>
            @empty
                <div class="dtc-advising-history-empty"><i data-lucide="calendar-days" aria-hidden="true"></i><h2>No consultations yet</h2><p>Choose a Registrar service and an open time to request an appointment.</p><a class="dr-btn dr-btn--primary" href="{{ route('portal.advising.index', ['section' => 'booking']) }}">Book an appointment</a></div>
            @endforelse
        </section>
    @endif
</div>
@endsection

@section('css')

    <link rel="stylesheet" href="{{ asset('css/document-request-flow.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pickup-picker.css') }}?v={{ filemtime(public_path('css/pickup-picker.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/booking-create.css') }}">
    <link rel="stylesheet" href="{{ asset('css/advising-appointments.css') }}?v={{ filemtime(public_path('css/advising-appointments.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/record-lists.css') }}">
@endsection

@section('js')
    @if(request()->query('section') !== 'appointments' && $services->isNotEmpty() && $slots->isNotEmpty())
        <script src="{{ asset('js/advising-appointments.js') }}?v={{ filemtime(public_path('js/advising-appointments.js')) }}" defer></script>
    @endif
@endsection
