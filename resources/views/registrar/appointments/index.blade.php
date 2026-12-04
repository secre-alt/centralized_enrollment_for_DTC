@extends('adminlte::page')
@include('partials.navbar')

@section('title', 'Appointment Requests')

@section('content_header')
    <div class="rg-appointment-page-heading dtc-page-header dtc-record-header">
        <div>
            <h4 class="mb-0 font-weight-bold u-text">Registrar service appointments</h4>
            <p class="mb-0 u-text-secondary-sm">Manage in-person consultation requests and lifecycle.</p>
        </div>
        <nav class="rg-appointment-page-actions" aria-label="Appointment settings">
            <a href="{{ route('registrar.appointments.slots') }}" class="btn btn-primary rg-manage-slots">Manage slots</a>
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
<details class="card rg-appointment-report mb-3">
    <summary class="rg-appointment-report-heading">
        <span class="rg-appointment-report-copy"><strong id="appointmentReportHeading">Consultation summary</strong><span class="rg-appointment-report-hint">Appointments by service and status</span></span>
        <span class="rg-appointment-report-toggle"><span class="rg-summary-show">Show summary</span><span class="rg-summary-hide">Hide summary</span><i data-lucide="chevron-down" aria-hidden="true"></i></span>
    </summary>
    <div class="card-body">
        <p class="u-text-secondary-sm mb-3">Totals follow the search and filters below, across all statuses.</p>
        <div class="table-responsive"><table class="table table-sm mb-0" aria-labelledby="appointmentReportHeading"><thead><tr><th scope="col">Service</th><th scope="col">Status</th><th scope="col">Count</th></tr></thead><tbody>
        @forelse($report as $row)
            <tr><td>{{ $row->service?->name ?? 'Unavailable service' }}</td><td>{{ str_replace('_', ' ', ucfirst($row->status)) }}</td><td>{{ $row->total }}</td></tr>
        @empty
            <tr><td colspan="3">No appointments in this range.</td></tr>
        @endforelse
        </tbody>@if($report->isNotEmpty())<tfoot><tr><th scope="row" colspan="2">Total</th><td>{{ $report->sum('total') }}</td></tr></tfoot>@endif</table></div>
    </div>
</details>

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
    <div class="collapse {{ $filtersOpen ? 'show' : '' }}" id="appointmentFilters">
        <div class="dtc-fl-panel">
            <div class="dtc-fl-field"><label for="appointment-from">Appointment from</label><input id="appointment-from" class="form-control" type="date" name="from" value="{{ request('from') }}"></div>
            <div class="dtc-fl-field"><label for="appointment-to">Appointment to</label><input id="appointment-to" class="form-control" type="date" name="to" value="{{ request('to') }}"></div>

            <div class="dtc-fl-field"><label for="appointment-service">Service</label><select id="appointment-service" class="form-control" name="service_id"><option value="">All services</option>@foreach($services as $service)<option value="{{ $service->id }}" @selected((string) request('service_id') === (string) $service->id)>{{ $service->name }}{{ $service->is_active ? '' : ' (inactive)' }}</option>@endforeach</select></div>

            <div class="dtc-fl-field"><label for="appointment-schedule">Schedule</label><select id="appointment-schedule" class="form-control" name="schedule"><option value="">All schedules</option><option value="upcoming" @selected(request('schedule') === 'upcoming')>Upcoming / in progress</option><option value="past" @selected(request('schedule') === 'past')>Past</option></select></div>
            @include('partials.table-rows', ['tableRecords' => $appointments, 'tableId' => 'registrar-table-2', 'fixedRows' => true])
            <div class="dtc-fl-actions">
                <button type="submit" class="btn btn-primary">Apply</button>
            </div>
        </div>
    </div>
    @if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <nav class="rg-appointment-date-shortcuts" aria-label="Appointment date shortcuts">
        <p id="appointment-search-help" class="rg-appointment-search-help">Search name, email, reference, service or purpose.</p>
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
{{-- Status Filter Tabs --}}
        <nav class="rg-appointment-tabs dtc-record-tabs" aria-label="Appointment status">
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
    <div class="rg-appointment-results-toolbar dtc-record-results">
        <p>{{ $appointments->total() }} matching {{ \Illuminate\Support\Str::plural('appointment', $appointments->total()) }}</p>
        <div class="rg-appointment-sort">
            <label for="appointment-sort">Sort by</label>
            <select id="appointment-sort" form="appointment-search-form" class="form-control" name="sort"><option value="soonest" @selected($sort === 'soonest')>Appointment soonest</option><option value="latest" @selected($sort === 'latest')>Appointment latest</option><option value="newest" @selected($sort === 'newest')>Newest request</option></select>
            <button type="submit" form="appointment-search-form" class="btn btn-outline-primary" data-dtc-filter-submit>Sort</button>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
<table id="registrar-table-2" class="rg-record-table table mb-0 is-consultation">
                <caption class="sr-only">Consultation appointments</caption>
                <thead>
                    <tr>
                        <th scope="col">Student</th>
                        <th scope="col">Service</th>
                        <th scope="col">Date &amp; Time</th>
                        <th scope="col">Purpose</th>

                        <th scope="col">Status</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($appointments as $appointment)
                    @php $confirmationTimePassed = $appointment->slot->hasStarted(); @endphp
                    <tr>
                        <td data-reg-label="Student">
                            <div class="u-flex-center-gap-10 rg-appointment-student">
                                <x-dtc.user-avatar :user="$appointment->user" style="width:34px;height:34px;border-radius:50%;
                                            background:var(--dtc-primary);
                                            display:flex;align-items:center;justify-content:center;
                                            color:#fff;font-weight:600;font-size:12px;flex-shrink:0;" />
                                <div class="rg-appointment-student-info">
                                    <div class="u-text-sm-bold-primary rg-appointment-student-name">{{ $appointment->user->name }}</div>
                                    <div class="u-text-xs-secondary rg-appointment-student-email" title="{{ $appointment->user->email }}">{{ $appointment->user->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td data-reg-label="Service">

                                <span class="rg-consultation-service">{{ $appointment->service?->name }}</span>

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

                                <span class="rg-appointment-purpose-preview" title="{{ $appointment->purpose ?: 'Not provided' }}">{{ $appointment->purpose ?: 'Not provided' }}</span>

                        </td>

                        <td data-reg-label="Status">
                            <x-dtc.status-badge :status="ucfirst($appointment->status)" />
                        </td>
                        <td data-reg-label="Actions">
                            <div class="u-actions-gap u-gap-8 rg-booking-actions">
                                    <button type="button" class="btn btn-sm btn-outline-secondary rg-booking-details" data-toggle="modal" data-target="#appointmentDetailsModal{{ $appointment->id }}" aria-label="Details for {{ $appointment->user->name }}'s appointment" title="View appointment details"><i data-lucide="eye" aria-hidden="true"></i><span class="sr-only">Details</span></button>

                                    @if($appointment->status === 'pending' && !$confirmationTimePassed)
                                        <form method="POST" action="{{ route('registrar.appointments.confirm', $appointment) }}">
                                            @csrf @include('partials.appointment-command', ['lifecycleAppointment' => $appointment])
                                            <button class="btn btn-sm btn-primary rg-booking-confirm rg-booking-next" type="submit"
                                                data-dtc-confirm
                                                data-dtc-confirm-title="Confirm appointment?"
                                                data-dtc-confirm-message="The consultation appointment for {subject} will be confirmed."
                                                data-dtc-confirm-subject="{{ $appointment->user->name }}"
                                                data-dtc-confirm-ok="Confirm"
                                                data-dtc-confirm-tone="neutral">Confirm</button>
                                        </form>
                                    @elseif($appointment->status === 'pending')
                                        <span class="u-text-xs-secondary">Time passed</span>
                                    @elseif($appointment->status === 'confirmed')
                                        @if($appointment->slot->date === today()->toDateString())
                                        <form method="POST" action="{{ route('registrar.appointments.check-in', $appointment) }}">
                                            @csrf @include('partials.appointment-command', ['lifecycleAppointment' => $appointment])
                                            <button class="btn btn-sm btn-primary rg-booking-next" type="submit">Check in</button>
                                        </form>
                                        @endif
                                    @elseif($appointment->status === 'checked_in')
                                        <form method="POST" action="{{ route('registrar.appointments.complete', $appointment) }}">
                                            @csrf @include('partials.appointment-command', ['lifecycleAppointment' => $appointment])
                                            <button class="btn btn-sm btn-primary rg-booking-next" type="submit">Complete</button>
                                        </form>
                                    @endif

                            </div>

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
                                                <div><dt>Email</dt><dd>{{ $appointment->user->email }}</dd></div>
                                                <div><dt>Scheduled for</dt><dd>{{ \Carbon\Carbon::parse($appointment->slot->date)->format('M d, Y') }} &middot; {{ \Carbon\Carbon::parse($appointment->slot->start_time)->format('h:i A') }}</dd></div>
                                                <div><dt>Status</dt><dd>{{ ucfirst(str_replace('_', ' ', $appointment->status)) }}</dd></div>
                                                <div><dt>Reference</dt><dd>{{ $appointment->reference_number }}</dd></div>
                                                <div><dt>Purpose</dt><dd>{{ $appointment->purpose ?: 'None provided' }}</dd></div>
                                                @if($appointment->rejection_reason)<div><dt>Rejection reason</dt><dd>{{ $appointment->rejection_reason }}</dd></div>@endif
                                                @if($appointment->cancellation_reason)<div><dt>Cancellation reason</dt><dd>{{ $appointment->cancellation_reason }}</dd></div>@endif
                                                @if($appointment->staff_remarks)<div><dt>Staff note</dt><dd>{{ $appointment->staff_remarks }}</dd></div>@endif
                                            </dl>
                                            @if($appointment->status === 'pending')
                                                @if($confirmationTimePassed)
                                                    <p class="u-text-secondary">The scheduled start has passed. This request can no longer be confirmed; review the request below or contact the requester.</p>
                                                @endif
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

                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-5">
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

@push('css')<link rel="stylesheet" href="{{ asset('css/record-lists.css') }}">@endpush
