@extends('adminlte::page')
@include('partials.navbar')

@section('title', 'Appointment Requests')

@section('content_header')
    <div class="rg-appointment-page-heading">
        <div>
            <h4 class="mb-0 font-weight-bold u-text">{{ $kind === 'historical' ? 'Historical document appointments' : 'Registrar service appointments' }}</h4>
            <p class="mb-0 u-text-secondary-sm">{{ $kind === 'historical' ? 'Read-only appointment history; continue document and payment actions in their own workspaces.' : 'Manage in-person consultation requests and lifecycle.' }}</p>
        </div>
        <nav class="rg-appointment-page-actions" aria-label="Appointment settings">
            <a href="{{ route('registrar.appointments.slots') }}" class="btn btn-primary dtc-header-btn rg-manage-slots"><i data-lucide="clock" aria-hidden="true"></i><span class="dtc-header-btn-label">Manage slots</span></a>
            <a href="{{ route('registrar.appointments.services.index') }}" class="btn btn-outline-primary">Manage services</a>
        </nav>
    </div>
@endsection

@push('css')
<link rel="stylesheet" href="{{ asset('css/dtc-filters.css') }}">
<link rel="stylesheet" href="{{ asset('css/registrar-workspace.css') }}">
<link rel="stylesheet" href="{{ asset('css/registrar-appointments-polish.css') }}">
@endpush
@section('content')
<div class="registrar-workspace rg-appointments">
<section class="rg-appt-context" aria-label="Appointment workflow information">
    <p>{{ $kind === 'historical' ? 'Historical document visits are read-only. Manage document status and payments in their own workspaces.' : 'Consultations are free. Document requests and walk-in collection are handled separately.' }}</p>
    <nav class="rg-appt-context-links" aria-label="Related appointment workspaces">
        <a href="{{ route('registrar.appointments.index', ['kind' => $kind === 'historical' ? 'consultation' : 'historical']) }}"><i data-lucide="calendar-check" aria-hidden="true"></i>{{ $kind === 'historical' ? 'Consultation appointments' : 'Historical document visits' }}</a>
        <a href="{{ route('registrar.documents.index') }}"><i data-lucide="folder-open" aria-hidden="true"></i>Document requests</a>
        @hasanyrole('registrar|admin')
            <a href="{{ route('registrar.claiming-appointments.index') }}"><i data-lucide="history" aria-hidden="true"></i>Past claiming visits</a>
        @endhasanyrole
    </nav>
</section>

@if($kind === 'consultation')
<details class="card rg-appointment-report mb-3">
    <summary class="rg-appointment-report-heading">
        <span id="appointmentReportHeading">Consultation summary</span>
        <span class="rg-appointment-report-hint">View totals by service and status</span>
        <i data-lucide="chevron-down" aria-hidden="true"></i>
    </summary>
    <div class="card-body">
        <p class="u-text-secondary-sm mb-3">Totals follow the search and filters below, across all statuses.</p>
        <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Service</th><th>Status</th><th>Appointments</th></tr></thead><tbody>
        @forelse($report as $row)
            <tr><td>{{ $row->service?->name ?? 'Unavailable service' }}</td><td>{{ str_replace('_', ' ', ucfirst($row->status)) }}</td><td>{{ $row->total }}</td></tr>
        @empty
            <tr><td colspan="3">No appointments in this range.</td></tr>
        @endforelse
        </tbody></table></div>
    </div>
</details>
@endif

@php
    $filterQuery = request()->only(['search', 'from', 'to', 'service_id', 'schedule', 'sort', 'per_page']);
    $filterChips = collect([
        'search' => request()->filled('search') ? 'Search: '.request('search') : null,
        'dates' => request()->filled('from') || request()->filled('to')
            ? (request()->filled('from') ? \Carbon\Carbon::parse(request('from'))->format('M j, Y') : 'Any start').' to '.(request()->filled('to') ? \Carbon\Carbon::parse(request('to'))->format('M j, Y') : 'Any end') : null,
        'service_id' => $kind === 'consultation' && request()->filled('service_id') ? 'Service: '.$services->firstWhere('id', request('service_id'))?->name : null,
        'schedule' => request()->filled('schedule') ? ucfirst(request('schedule')).' schedule' : null,
    ])->filter();
    $advancedFilterCount = $filterChips->except('search')->count();
    $filtersOpen = $advancedFilterCount > 0 || $errors->any();
    $clearFilterUrl = route('registrar.appointments.index', ['kind' => $kind, 'status' => $status, 'sort' => $sort]);
@endphp
<form method="GET" action="{{ route('registrar.appointments.index') }}" id="appointment-search-form" class="dtc-fl rg-appointment-search" aria-label="Search and filter appointments">
    <input type="hidden" name="kind" value="{{ $kind }}">
    <input type="hidden" name="status" value="{{ $status }}">
    <div class="dtc-fl-toolbar">
        <div class="dtc-pay-search dtc-fl-search">
            <i data-lucide="search" class="dtc-pay-search-icon" aria-hidden="true"></i>
            <input type="search" name="search" class="dtc-pay-search-input" value="{{ request('search') }}" placeholder="Search appointments" aria-label="Search appointments" aria-describedby="appointment-search-help">
        </div>
        <button type="button" class="dtc-fl-toggle" data-toggle="collapse" data-target="#appointmentFilters" aria-expanded="{{ $filtersOpen ? 'true' : 'false' }}" aria-controls="appointmentFilters">
            <i data-lucide="sliders-horizontal" aria-hidden="true"></i><span>Filters</span>@if($advancedFilterCount)<span class="dtc-fl-count">{{ $advancedFilterCount }}</span>@endif
        </button>
        <button type="submit" class="sr-only">Search appointments</button>
    </div>
    <p id="appointment-search-help" class="rg-appointment-search-help">Search name, email, reference, service or purpose.</p>
    <div class="collapse {{ $filtersOpen ? 'show' : '' }}" id="appointmentFilters">
        <div class="dtc-fl-panel">
            <div class="dtc-fl-field"><label for="appointment-from">Appointment from</label><input id="appointment-from" class="form-control" type="date" name="from" value="{{ request('from') }}"></div>
            <div class="dtc-fl-field"><label for="appointment-to">Appointment to</label><input id="appointment-to" class="form-control" type="date" name="to" value="{{ request('to') }}"></div>
            @if($kind === 'consultation')
            <div class="dtc-fl-field"><label for="appointment-service">Service</label><select id="appointment-service" class="form-control" name="service_id"><option value="">All services</option>@foreach($services as $service)<option value="{{ $service->id }}" @selected((string) request('service_id') === (string) $service->id)>{{ $service->name }}{{ $service->is_active ? '' : ' (inactive)' }}</option>@endforeach</select></div>
            @endif
            <div class="dtc-fl-field"><label for="appointment-schedule">Schedule</label><select id="appointment-schedule" class="form-control" name="schedule"><option value="">All schedules</option><option value="upcoming" @selected(request('schedule') === 'upcoming')>Upcoming / in progress</option><option value="past" @selected(request('schedule') === 'past')>Past</option></select></div>
            @include('partials.table-rows', ['tableRecords' => $appointments, 'tableId' => 'registrar-table-2', 'fixedRows' => true])
            <div class="dtc-fl-actions">
                <button type="submit" class="btn btn-primary">Apply</button>
            </div>
        </div>
    </div>
    @if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <nav class="rg-appointment-date-shortcuts" aria-label="Appointment date shortcuts">
        @foreach(['Today' => [today('Asia/Manila'), today('Asia/Manila')], 'Tomorrow' => [today('Asia/Manila')->addDay(), today('Asia/Manila')->addDay()], 'This week' => [today('Asia/Manila')->startOfWeek(), today('Asia/Manila')->endOfWeek()]] as $label => [$start, $end])
            <a href="{{ route('registrar.appointments.index', array_merge($filterQuery, ['kind' => $kind, 'status' => $status, 'from' => $start->toDateString(), 'to' => $end->toDateString()])) }}">{{ $label }}</a>
        @endforeach
    </nav>
    @if($filterChips->isNotEmpty())
    <nav class="rg-appointment-filter-chips" aria-label="Active appointment filters">
        @foreach($filterChips as $key => $label)
            <a href="{{ route('registrar.appointments.index', array_merge(\Illuminate\Support\Arr::except($filterQuery, $key === 'dates' ? ['from', 'to'] : [$key]), ['kind' => $kind, 'status' => $status])) }}" aria-label="Remove {{ $label }}">{{ $label }} <span aria-hidden="true">&times;</span></a>
        @endforeach
        <a class="dtc-fl-clear" href="{{ $clearFilterUrl }}">Clear filters</a>
    </nav>
    @endif
</form>
{{-- Pending GCash Payments Alert --}}
@if($pendingPayments->isNotEmpty())
<div class="card mb-3" style="border-left: 4px solid var(--dtc-warning, #F59E0B);">
    <div class="card-header d-flex align-items-center" style="gap:10px;">
        <div class="dtc-icon-swatch is-warning">
            <i data-lucide="smartphone"></i>
        </div>
        <div class="flex-1">
            <div class="font-weight-bold u-text" style="font-size:13px;">
                GCash Payments Awaiting Verification
            </div>
            <div class="u-text-secondary-sm">{{ $pendingPayments->count() }} submission{{ $pendingPayments->count() !== 1 ? 's' : '' }} need review</div>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            @include('partials.table-rows', ['tableRecords' => $pendingPayments, 'tableId' => 'registrar-table-1', 'fixedRows' => true])
<table id="registrar-table-1" class="rg-record-table table mb-0">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Document</th>
                        <th>Date</th>
                        <th>Reference No.</th>
                        <th>Submitted</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($pendingPayments as $payment)
                    <tr>
                        <td data-reg-label="Student">
                            <div class="u-flex-center-gap-10">
                                <x-dtc.user-avatar :user="$payment->appointment->user" style="width:30px;height:30px;border-radius:50%;
                                            background:var(--dtc-primary);
                                            display:flex;align-items:center;justify-content:center;
                                            color:#fff;font-weight:600;font-size:12px;flex-shrink:0;" />
                                <div>
                                    <div class="u-text-sm-bold-primary">{{ $payment->appointment->user->name }}</div>
                                    <div class="u-text-xs-secondary">{{ $payment->appointment->user->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td data-reg-label="Document">
                            <span class="dtc-status-badge is-info" style="font-weight:600;">
                                {{ ucfirst($payment->appointment->document_type) }}
                            </span>
                        </td>
                        <td data-reg-label="Date" style="font-size:12px;color:var(--dtc-text);">
                            {{ \Carbon\Carbon::parse($payment->appointment->slot->date)->format('M d, Y') }}
                        </td>
                        <td data-reg-label="Reference No.">
                            <span style="font-size:12px;font-weight:600;font-family:monospace;
                                         color:var(--dtc-text);letter-spacing: 0;">
                                {{ $payment->reference_number }}
                            </span>
                        </td>
                        <td data-reg-label="Submitted" style="font-size:12px;color:var(--dtc-text-muted);">
                            {{ $payment->created_at->diffForHumans() }}
                        </td>
                        <td data-reg-label="Actions">
                            <div class="u-actions-gap">
                                {{-- View Proof --}}
                                <a href="{{ route('registrar.appointments.payments.proof', $payment) }}"
                                   target="_blank"
                                   class="dtc-icon-btn"
                                   title="View proof of payment">
                                    <i data-lucide="eye"></i>
                                </a>

                                {{-- Verify --}}
                                <form id="verify-pay-{{ $payment->id }}"
                                      method="POST"
                                      action="{{ route('registrar.appointments.payments.verify', $payment) }}">
                                    @csrf
                                    <button type="button"
                                            class="dtc-icon-btn success"
                                            title="Verify payment"
                                            data-dtc-confirm
                                            data-dtc-confirm-title="Verify GCash payment?"
                                            data-dtc-confirm-message="Verify the GCash payment from {subject} after confirming reference {{ $payment->reference_number }} in the payment records."
                                            data-dtc-confirm-subject="{{ $payment->appointment->user->name }}"
                                            data-dtc-confirm-ok="Verify"
                                            data-dtc-confirm-tone="success"
                                            data-dtc-confirm-form="#verify-pay-{{ $payment->id }}">
                                        <i data-lucide="check-circle"></i>
                                    </button>
                                </form>

                                {{-- Reject --}}
                                <button type="button"
                                        class="dtc-icon-btn danger"
                                        title="Reject payment"
                                        data-toggle="modal"
                                        data-target="#rejectPayModal{{ $payment->id }}">
                                    <i data-lucide="x-circle"></i>
                                </button>
                            </div>

                            {{-- Reject Payment Modal --}}
                            <div class="modal fade" id="rejectPayModal{{ $payment->id }}" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form method="POST" id="reject-appointment-payment-{{ $payment->id }}"
                                              action="{{ route('registrar.appointments.payments.reject', $payment) }}">
                                            @csrf
                                            <div class="modal-header">
                                                <h5 class="modal-title">Reject GCash Payment</h5>
                                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="d-flex align-items-center mb-3"
                                                     style="gap:10px; background:var(--dtc-surface-soft);
                                                            border-radius:10px; padding:12px;">
                                                    <i data-lucide="smartphone"
                                                       style="color:var(--dtc-primary);width:18px;height:18px;flex-shrink:0;"></i>
                                                    <div style="font-size:12px;color:var(--dtc-text-secondary);">
                                                        <strong style="color:var(--dtc-text);">{{ $payment->appointment->user->name }}</strong>
                                                        submitted ref <strong>#{{ $payment->reference_number }}</strong>
                                                        {{ $payment->created_at->diffForHumans() }}
                                                    </div>
                                                </div>
                                                <div class="form-group mb-0">
                                                    <label for="registrar-appointments-index-rejection-reason-{{ $payment->id }}" style="font-size:13px;font-weight:600;color:var(--dtc-text);">
                                                        Rejection Reason <span style="color:var(--dtc-danger);">*</span>
                                                    </label>
                                                    <textarea id="registrar-appointments-index-rejection-reason-{{ $payment->id }}" name="rejection_reason"
                                                              class="form-control" rows="3" required
                                                              placeholder="e.g. Reference number does not match our records..."></textarea>
                                                </div>
                                            </div>
                                            <div class="modal-footer dtc-action-footer">
                                                <button type="button" class="btn btn-secondary"
                                                        data-dismiss="modal">Keep payment</button>
                                                <button type="button" class="btn btn-danger" data-dtc-confirm data-dtc-confirm-tone="danger" data-dtc-confirm-title="Reject payment?" data-dtc-confirm-message="The GCash payment from {subject} will be rejected with the entered reason." data-dtc-confirm-subject="{{ $payment->appointment->user->name }}" data-dtc-confirm-ok="Reject" data-dtc-confirm-form="#reject-appointment-payment-{{ $payment->id }}">
                                                    Reject payment
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif
{{-- Status Filter Tabs --}}
        <nav class="rg-appointment-tabs" aria-label="Appointment status">
            @foreach([
                ['key' => 'pending',   'label' => 'Pending'],
                ['key' => 'confirmed', 'label' => 'Confirmed'],
                ['key' => 'checked_in', 'label' => 'Checked in'],
                ['key' => 'completed', 'label' => 'Completed'],
                ['key' => 'cancelled', 'label' => 'Cancelled'],
                ['key' => 'rejected', 'label' => 'Rejected'],
                ['key' => 'no_show', 'label' => 'No-show'],
                ['key' => 'all',       'label' => 'All'],
            ] as $tab)
            <a href="{{ route('registrar.appointments.index', array_merge($filterQuery, ['status' => $tab['key'], 'kind' => $kind])) }}"
               aria-current="{{ $status === $tab['key'] ? 'page' : 'false' }}"
               class="rg-appointment-tab {{ $status === $tab['key'] ? 'is-active' : '' }}"
               >
                @if($tab['key'] === 'all')
                    <i data-lucide="list" aria-hidden="true"></i>
                @endif
                {{ $tab['label'] }}
                    <span class="rg-appointment-tab-count">
                        {{ $counts[$tab['key']] ?? 0 }}
                    </span>
            </a>
            @endforeach
        </nav>
<div class="card rg-appointment-queue">
    <div class="rg-appointment-results-toolbar">
        <p>{{ $appointments->total() }} matching {{ \Illuminate\Support\Str::plural('appointment', $appointments->total()) }}</p>
        <div class="rg-appointment-sort">
            <label for="appointment-sort">Sort by</label>
            <select id="appointment-sort" form="appointment-search-form" class="form-control" name="sort"><option value="soonest" @selected($sort === 'soonest')>Appointment soonest</option><option value="latest" @selected($sort === 'latest')>Appointment latest</option><option value="newest" @selected($sort === 'newest')>Newest request</option></select>
            <button type="submit" form="appointment-search-form" class="btn btn-outline-primary">Sort</button>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
<table id="registrar-table-2" class="rg-record-table table mb-0 {{ $kind === 'consultation' ? 'is-consultation' : '' }}">
                <caption class="sr-only">{{ $kind === 'consultation' ? 'Consultation appointments' : 'Historical document appointments' }}</caption>
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>{{ $kind === 'consultation' ? 'Service' : 'Document' }}</th>
                        <th>Date &amp; Time</th>
                        <th>Purpose</th>
                        @if($kind === 'historical')<th>Payment</th>@endif
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($appointments as $appointment)
                    @php $pay = $appointment->latestPayment; @endphp
                    <tr>
                        <td data-reg-label="Student">
                            <div class="u-flex-center-gap-10 rg-appointment-student">
                                <x-dtc.user-avatar :user="$appointment->user" style="width:34px;height:34px;border-radius:50%;
                                            background:var(--dtc-primary);
                                            display:flex;align-items:center;justify-content:center;
                                            color:#fff;font-weight:600;font-size:12px;flex-shrink:0;" />
                                <div class="rg-appointment-student-info">
                                    <div class="u-text-sm-bold-primary rg-appointment-student-name">{{ $appointment->user->name }}</div>
                                    <div class="u-text-xs-secondary rg-appointment-student-email">{{ $appointment->user->email }}</div>
                                    <div class="u-text-xs-secondary rg-appointment-student-role">{{ $appointment->user->hasRole('alumni') ? 'Alumni' : ($appointment->user->hasRole('student') ? 'Student' : 'Applicant') }}</div>
                                </div>
                            </div>
                        </td>
                        <td data-reg-label="{{ $kind === 'consultation' ? 'Service' : 'Document' }}">
                            @if ($appointment->appointment_service_id)
                                <span class="rg-consultation-service">{{ $appointment->service?->name }}</span>
                            @else
                            @if ($appointment->documentRequests->isNotEmpty())
                                @foreach ($appointment->documentRequests as $documentRequest)
                                    <div class="rg-document-entry">
                                        <span class="dtc-status-badge is-info rg-document-name">{{ $documentRequest->document_label }} &times; {{ $documentRequest->copies }}</span>
                                        <span class="rg-document-meta">{{ ucfirst($documentRequest->status) }} <span aria-hidden="true">&middot;</span> &#8369;{{ number_format($documentRequest->fee, 2) }}</span>
                                    </div>
                                @endforeach
                            @else
                                <span class="dtc-status-badge is-info rg-document-name">{{ ucfirst($appointment->document_type) }}</span>
                            @endif
                            @endif
                        </td>
                        <td data-reg-label="Date &amp; Time">
                            <div class="rg-appointment-date">
                                {{ \Carbon\Carbon::parse($appointment->slot->date)->format('M d, Y') }}
                            </div>
                            <div class="rg-appointment-time">
                                {{ \Carbon\Carbon::parse($appointment->slot->start_time)->format('h:i A') }}
                            </div>
                        </td>
                        <td data-reg-label="Purpose" class="rg-appointment-purpose">
                            @if($appointment->appointment_service_id)
                                <span>{{ $appointment->purpose ?: '—' }}</span>
                            @else
                                <div>{{ $appointment->purpose ?: 'No purpose provided' }}</div>
                                @if($appointment->rejection_reason)<div class="text-danger">Reason: {{ $appointment->rejection_reason }}</div>@endif
                                @if($appointment->cancellation_reason)<div class="text-muted">Reason: {{ $appointment->cancellation_reason }}</div>@endif
                                @if($appointment->staff_remarks)<div class="text-muted"><strong>Staff-only:</strong> {{ $appointment->staff_remarks }}</div>@endif
                            @endif
                        </td>
                        @if($kind === 'historical')
                        <td data-reg-label="Payment">
                            @if($appointment->paymentNotRequired())
                                <span class="dtc-status-badge is-info rg-payment-status">No Payment Required</span>
                            @elseif(!$pay)
                                <span class="rg-payment-empty">&mdash;</span>
                            @elseif($pay->payment_method === 'walk_in' && $pay->status !== 'verified')
                                <span class="dtc-status-badge is-warning rg-payment-status">Walk-in unpaid</span>
                            @elseif($pay->payment_method === 'walk_in')
                                <span class="dtc-status-badge is-success rg-payment-status">
                                    <i data-lucide="building-2" aria-hidden="true"></i> Walk-in paid
                                </span>
                            @elseif($pay->status === 'verified')
                                <span class="dtc-status-badge is-success rg-payment-status">
                                    <i data-lucide="check-circle" aria-hidden="true"></i> GCash verified
                                </span>
                            @elseif($pay->status === 'pending')
                                <span class="dtc-status-badge is-warning rg-payment-status">
                                    <i data-lucide="clock" aria-hidden="true"></i> {{ $pay->is_document_bundle ? 'Awaiting Cashier' : 'GCash pending' }}
                                </span>
                            @elseif($pay->status === 'rejected')
                                <span class="dtc-status-badge is-danger rg-payment-status">
                                    <i data-lucide="x-circle" aria-hidden="true"></i> GCash rejected
                                </span>
                            @else
                                <span class="dtc-status-badge is-neutral rg-payment-status">Payment status unavailable</span>
                            @endif
                            @if($pay && $pay->is_document_bundle)
                                <div class="rg-payment-total"><span>Total due</span><strong>&#8369;{{ number_format($pay->amount, 2) }}</strong></div>
                            @endif
                        </td>
                        @endif
                        <td data-reg-label="Status">
                            <x-dtc.status-badge :status="ucfirst($appointment->status)" />
                        </td>
                        <td data-reg-label="Actions">
                            <div class="u-actions-gap">
                                @if($appointment->appointment_service_id)
                                    @if($appointment->status === 'pending')
                                        <form method="POST" action="{{ route('registrar.appointments.confirm', $appointment) }}">
                                            @csrf @include('partials.appointment-command', ['lifecycleAppointment' => $appointment])
                                            <button class="btn btn-sm btn-primary rg-booking-confirm" type="submit"
                                                data-dtc-confirm
                                                data-dtc-confirm-title="Confirm appointment?"
                                                data-dtc-confirm-message="The consultation appointment for {subject} will be confirmed."
                                                data-dtc-confirm-subject="{{ $appointment->user->name }}"
                                                data-dtc-confirm-ok="Confirm"
                                                data-dtc-confirm-tone="neutral">Confirm</button>
                                        </form>
                                    @elseif($appointment->status === 'confirmed')
                                        @if($appointment->slot->date === today()->toDateString())
                                        <form method="POST" action="{{ route('registrar.appointments.check-in', $appointment) }}">
                                            @csrf @include('partials.appointment-command', ['lifecycleAppointment' => $appointment])
                                            <button class="btn btn-sm btn-outline-primary" type="submit">Check in</button>
                                        </form>
                                        @endif
                                    @elseif($appointment->status === 'checked_in')
                                        <form method="POST" action="{{ route('registrar.appointments.complete', $appointment) }}">
                                            @csrf @include('partials.appointment-command', ['lifecycleAppointment' => $appointment])
                                            <button class="btn btn-sm btn-success" type="submit">Complete</button>
                                        </form>
                                    @endif
                                    <button type="button" class="btn btn-sm btn-outline-secondary rg-booking-details" data-toggle="modal" data-target="#appointmentDetailsModal{{ $appointment->id }}" aria-label="Details for {{ $appointment->user->name }}'s appointment">Details</button>
                                @elseif($appointment->visit_type === 'claiming')
                                    @hasanyrole('registrar|admin')
                                    <a href="{{ route('registrar.claiming-appointments.index') }}" class="btn btn-sm btn-outline-primary">View handover</a>
                                    @endhasanyrole
                                @else
                                    <span style="font-size:12px;color:var(--dtc-text-muted);">&mdash;</span>
                                @endif
                            </div>

                            @if($appointment->appointment_service_id)
                            <div class="modal fade rg-appointment-details-modal" id="appointmentDetailsModal{{ $appointment->id }}" tabindex="-1" role="dialog" aria-labelledby="appointmentDetailsTitle{{ $appointment->id }}" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="appointmentDetailsTitle{{ $appointment->id }}">Appointment details</h5>
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                                        </div>
                                        <div class="modal-body">
                                            <p class="rg-appointment-details-lead"><strong>{{ $appointment->user->name }}</strong><span>{{ $appointment->service?->name }}</span></p>
                                            <dl class="rg-appointment-details-list">
                                                <div><dt>Scheduled for</dt><dd>{{ \Carbon\Carbon::parse($appointment->slot->date)->format('M d, Y') }} &middot; {{ \Carbon\Carbon::parse($appointment->slot->start_time)->format('h:i A') }}</dd></div>
                                                <div><dt>Status</dt><dd>{{ ucfirst(str_replace('_', ' ', $appointment->status)) }}</dd></div>
                                                <div><dt>Reference</dt><dd>{{ $appointment->reference_number }}</dd></div>
                                                <div><dt>Purpose</dt><dd>{{ $appointment->purpose ?: 'None provided' }}</dd></div>
                                                @if($appointment->rejection_reason)<div><dt>Rejection reason</dt><dd>{{ $appointment->rejection_reason }}</dd></div>@endif
                                                @if($appointment->cancellation_reason)<div><dt>Cancellation reason</dt><dd>{{ $appointment->cancellation_reason }}</dd></div>@endif
                                                @if($appointment->staff_remarks)<div><dt>Staff note</dt><dd>{{ $appointment->staff_remarks }}</dd></div>@endif
                                            </dl>
                                            @if($appointment->status === 'pending')
                                                <details class="rg-appointment-details-action">
                                                    <summary>Reject request</summary>
                                                    <form method="POST" action="{{ route('registrar.appointments.reject', $appointment) }}">
                                                        @csrf @include('partials.appointment-command', ['lifecycleAppointment' => $appointment])
                                                        <label for="reject-reason-{{ $appointment->id }}">Reason shown to the student</label>
                                                        <textarea class="form-control" id="reject-reason-{{ $appointment->id }}" name="rejection_reason" maxlength="500" rows="3" required></textarea>
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">Reject request</button>
                                                    </form>
                                                </details>
                                            @elseif($appointment->status === 'confirmed')
                                                <details class="rg-appointment-details-action">
                                                    <summary>Cancel appointment</summary>
                                                    <form method="POST" action="{{ route('registrar.appointments.cancel', $appointment) }}">
                                                        @csrf @include('partials.appointment-command', ['lifecycleAppointment' => $appointment])
                                                        <label for="cancel-reason-{{ $appointment->id }}">Cancellation reason</label>
                                                        <textarea class="form-control" id="cancel-reason-{{ $appointment->id }}" name="remarks" maxlength="500" rows="3" required></textarea>
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">Cancel appointment</button>
                                                    </form>
                                                </details>
                                                @if($appointment->scheduleHasPassed())
                                                    <form class="rg-appointment-no-show" method="POST" action="{{ route('registrar.appointments.no-show', $appointment) }}">
                                                        @csrf @include('partials.appointment-command', ['lifecycleAppointment' => $appointment])
                                                        <button type="submit" class="btn btn-sm btn-outline-secondary" data-dtc-confirm data-dtc-confirm-title="Mark appointment no-show?" data-dtc-confirm-message="The appointment for {subject} will be marked no-show." data-dtc-confirm-subject="{{ $appointment->user->name }}" data-dtc-confirm-ok="Mark no-show">Mark no-show</button>
                                                    </form>
                                                @endif
                                            @endif
                                            @if(in_array($appointment->status, ['pending', 'confirmed', 'checked_in', 'completed'], true))
                                                <details class="rg-appointment-details-action">
                                                    <summary>{{ $appointment->staff_remarks ? 'Edit staff note' : 'Add staff note' }}</summary>
                                                    <form method="POST" action="{{ route('registrar.appointments.remarks', $appointment) }}">
                                                        @csrf @include('partials.appointment-command', ['lifecycleAppointment' => $appointment])
                                                        <label for="staff-remarks-{{ $appointment->id }}">Private note</label>
                                                        <textarea class="form-control" id="staff-remarks-{{ $appointment->id }}" name="staff_remarks" maxlength="4000" rows="3">{{ $appointment->staff_remarks }}</textarea>
                                                        <button type="submit" class="btn btn-sm btn-outline-primary">Save note</button>
                                                    </form>
                                                </details>
                                            @endif
                                        </div>
                                        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button></div>
                                    </div>
                                </div>
                            </div>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ $kind === 'consultation' ? 6 : 7 }}" class="text-center py-5">
                            <i data-lucide="calendar-check" class="mb-3 u-border-color" style="width:3em;height:3em;"></i>
                            <p style="color:var(--dtc-text-muted);font-size:13px;">
                                No appointments match the selected filters and status.
                                @if(request('schedule') === 'past' && request()->filled('from') && request('from') > today('Asia/Manila')->toDateString())
                                    Past appointments cannot fall in a future date range. Choose an earlier date or change Schedule.
                                @elseif(request('schedule') === 'upcoming' && request()->filled('to') && request('to') < today('Asia/Manila')->toDateString())
                                    Upcoming appointments cannot fall in a past date range. Choose a later date or change Schedule.
                                @else
                                    Try another status, widen the date range or clear filters.
                                @endif
                            </p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card-footer u-panel-footer">
        <div class="d-flex justify-content-between align-items-center flex-wrap u-gap-15">
            <small class="u-text-secondary">
                Showing
                <strong>{{ $appointments->firstItem() ?? 0 }}</strong>
                to
                <strong>{{ $appointments->lastItem() ?? 0 }}</strong>
                of
                <strong>{{ $appointments->total() }}</strong>
                appointments
            </small>
            <div>{{ $appointments->onEachSide(1)->links('pagination::bootstrap-4') }}</div>
        </div>
    </div>
</div>


</div>
@endsection

@section('css')
<style>
.dtc-tab-active {
    box-shadow: inset 0 0 0 2px currentColor;
    font-weight: 600 !important;
}
</style>
@endsection
