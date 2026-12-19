@extends('layouts.public')
@section('title', 'Entrance examination')
@section('styles')
<link rel="stylesheet" href="{{ asset('css/document-request-flow.css') }}?v={{ filemtime(public_path('css/document-request-flow.css')) }}">
<link rel="stylesheet" href="{{ asset('css/pickup-picker.css') }}?v={{ filemtime(public_path('css/pickup-picker.css')) }}">
<link rel="stylesheet" href="{{ asset('css/booking-create.css') }}?v={{ filemtime(public_path('css/booking-create.css')) }}">
<link rel="stylesheet" href="{{ asset('css/advising-appointments.css') }}?v={{ filemtime(public_path('css/advising-appointments.css')) }}">
<link rel="stylesheet" href="{{ asset('css/entrance-examination.css') }}?v={{ filemtime(public_path('css/entrance-examination.css')) }}">
@endsection
@section('content')
<div class="dr dr-create dtc-booking-page dtc-advising-page exam-public @if($booking) exam-public--booked @endif">
    <header class="dr-head dtc-page-header dtc-booking-header dtc-advising-header">
        <div>
            <h1>Entrance examination</h1>
            <p>Application {{ $case->application->reference_no }} · {{ $case->school_year }}, {{ (int) $case->semester === 1 ? 'First semester' : 'Second semester' }}</p>
        </div>
    </header>

    @if(session('success'))
        <div class="dr-alert dr-alert--ok" role="status"><i data-lucide="circle-check" aria-hidden="true"></i>{{ session('success') }}</div>
    @endif
    @include('partials.examination-errors')

    <div class="dr-grid">
        <div class="dr-form">
            <section class="dr-sheet" aria-labelledby="exam-appointment-heading">
                @if($booking)
                    <div class="dr-sec">
                        <h2 class="dr-sec-title" id="exam-appointment-heading">Your appointment</h2>
                        <p class="dr-sec-hint">Reference {{ $booking->reference }} · <x-dtc.status-badge :status="$booking->status" /></p>
                        <dl class="exam-facts">
                            <div><dt>Date and time</dt><dd>{{ \Carbon\Carbon::parse($booking->session->date, 'Asia/Manila')->format('l, F j, Y') }} · {{ \Carbon\Carbon::parse($booking->session->start_time, 'Asia/Manila')->format('g:i A') }}–{{ \Carbon\Carbon::parse($booking->session->end_time, 'Asia/Manila')->format('g:i A') }} (Philippine time)</dd></div>
                            <div><dt>Venue</dt><dd>{{ $booking->session->venue }}</dd></div>
                            <div><dt>Instructions</dt><dd>{{ $booking->session->instructions ?: 'Contact the Registrar for examination instructions.' }}</dd></div>
                        </dl>
                        <p class="exam-status-note" role="status"><strong>{{ $tracking['label'] }}</strong>. {{ $tracking['message'] }}</p>
                        @if($tracking['closed'] && $booking->status !== 'completed')
                            <div class="dr-alert dr-alert--error" role="status">An office closure affects this appointment. Contact the Registrar before attending.</div>
                        @endif
                        <p class="exam-status-note">Contact the Registrar for review of cancellation or schedule changes; online changes are unavailable. Your booking and attendance history will be retained.</p>
                    </div>
                @else
                    <div class="dr-sec">
                        <h2 class="dr-sec-title" id="exam-appointment-heading">Request an appointment</h2>
                        <p class="dr-sec-hint">Choose a day, then select an open examination time. Times are shown in Philippine time. Your request will wait for Admin or Registrar approval.</p>
                        <form id="exam-booking" data-advising-form method="POST" action="{{ route('public.examination.book') }}">
                            @csrf
                            <input type="hidden" name="operation_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                            @php $selectedSessionId = is_scalar(old('session_id')) ? (string) old('session_id') : ''; @endphp
                            @if($sessions->isNotEmpty())
                                @php
                                    $slotDays = $sessions->groupBy(fn ($session) => \Carbon\Carbon::parse($session->date)->format('Y-m-d'));
                                    $selectedSession = $sessions->firstWhere('id', $selectedSessionId);
                                    $selectedAppointmentDate = \Carbon\Carbon::parse($selectedSession?->date ?? $sessions->first()->date)->format('Y-m-d');
                                @endphp
                                <fieldset class="exam-session-picker" data-advising-enhancement disabled hidden aria-label="Choose an examination date and time">
                                    @include('partials.advising-slot-picker', ['slotInputName' => 'session_id', 'selectedSlotId' => $selectedSessionId])
                                </fieldset>
                            @endif
                            <div class="dr-field" data-advising-fallback>
                                <label class="dr-label" for="session_id">Examination session</label>
                                <select id="session_id" name="session_id" class="dr-select" required>
                                    <option value="">Select a session</option>
                                    @foreach($sessions as $session)
                                        <option value="{{ $session->id }}" @selected($selectedSessionId === (string) $session->id)>{{ \Carbon\Carbon::parse($session->date)->format('D, M j, Y') }} · {{ \Carbon\Carbon::parse($session->start_time)->format('g:i A') }} · {{ $session->venue }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @if($sessions->isEmpty())<p class="exam-status-note" role="status">No sessions are currently published for your admission. Please check again later.</p>@endif
                        </form>
                    </div>
                @endif
                <div class="dr-sec" aria-labelledby="exam-result-heading">
                    <h2 class="dr-sec-title" id="exam-result-heading">Examination result</h2>
                    @if($result)
                        @if($result->revoked_at)<p class="exam-status-note" role="status">Your released result requires Registrar review. Contact the Registrar for assistance.</p>
                        @else
                            <p class="exam-status-note" role="status">Released result: <strong>{{ ucfirst($result->outcome) }}</strong></p>
                            @if($result->outcome === 'passed')<p class="exam-status-note">Your account activation instructions will be sent to your registered email. Check your inbox and spam folder. After activation you can continue with enrollment.</p>@endif
                        @endif
                    @else<p class="exam-status-note" role="status">No result has been released. Attendance alone does not provide admission clearance.</p>@endif
                </div>
            </section>
        </div>

        <aside class="dr-aside" aria-label="Appointment information">
            <section class="dr-slip">
                <div class="dr-slip-body">
                    <h2 class="dr-slip-title">Appointment details</h2>
                    <dl class="dr-slip-rows">
                        <div class="dr-slip-row"><dt>Type</dt><dd>Physical entrance examination</dd></div>
                        <div class="dr-slip-row"><dt>Approval</dt><dd>Admin or Registrar approval is required</dd></div>
                        <div class="dr-slip-row"><dt>Next step</dt><dd>{{ $tracking['message'] }}</dd></div>
                    </dl>
                </div>
                <div class="dr-slip-tear" aria-hidden="true"></div>
                <div class="dr-slip-foot">
                    @if(!$booking)
                        <button class="dr-btn dr-btn--gold" type="submit" form="exam-booking" @disabled($sessions->isEmpty()) data-dtc-confirm data-dtc-confirm-title="Request examination appointment?" data-dtc-confirm-message="A seat will be reserved while Admin or Registrar reviews your booking. Wait for approval before attending." data-dtc-confirm-ok="Submit" data-dtc-confirm-tone="info" data-dtc-confirm-form="#exam-booking">Request appointment</button>
                    @endif
                    <p class="dr-slip-note">Contact the Registrar for review of booking changes. Online changes are unavailable.</p>
                </div>
            </section>
            <details class="dr-next" open>
                <summary>What happens next</summary>
                <ol class="dr-next-list">
                    <li><strong>Request a session.</strong> Your seat is reserved while staff review your request.</li>
                    <li><strong>Wait for approval.</strong> Check this page before attending.</li>
                    <li><strong>Attend the examination.</strong> Follow the venue instructions shown with your appointment.</li>
                </ol>
            </details>
        </aside>
    </div>
</div>
@endsection

@section('scripts')
@if(!$booking && $sessions->isNotEmpty())
<script src="{{ asset('js/advising-appointments.js') }}?v={{ filemtime(public_path('js/advising-appointments.js')) }}" defer></script>
@endif
<script src="{{ asset('js/entrance-examination.js') }}?v={{ filemtime(public_path('js/entrance-examination.js')) }}" defer></script>
@endsection
