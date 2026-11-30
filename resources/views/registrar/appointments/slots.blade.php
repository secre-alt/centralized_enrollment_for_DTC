@extends('adminlte::page')
@include('partials.navbar')

@section('title', 'Manage Appointment Slots')
@section('content_header')
    <x-dtc.page-header title="Manage Appointment Slots" subtitle="Set available dates, times, and capacity for Registrar appointments.">
        <x-slot name="actions">
            <a href="{{ route('registrar.appointments.index') }}" class="dtc-btn dtc-btn-secondary">View Requests</a>
        </x-slot>
    </x-dtc.page-header>
@endsection

@push('css')
<link rel="stylesheet" href="{{ asset('css/registrar-workspace.css') }}">
@endpush
@section('content')
<div class="registrar-workspace dtc-slots-page">
    @if(!$appointmentSchedule)
        <div class="alert alert-info" role="status">Automatic slots are not configured yet. <a href="{{ route('registrar.appointments.schedule') }}">Configure office hours and capacity</a> to generate slots.</div>
    @endif

    <section class="card" aria-labelledby="add-slot-title">
        <div class="card-body">
            <h2 id="add-slot-title" class="dtc-slot-section-title">Add New Slot</h2>
            @if($errors->any() && !old('edit_slot_id'))
                <div class="alert alert-danger" role="alert">
                    <strong>The slot action could not be completed.</strong>
                    <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            <form class="dtc-slot-add-form" method="POST" action="{{ route('registrar.appointments.slots.store') }}">
                @csrf
                <div class="dtc-slot-field">
                    <label for="slot-date" class="dtc-slot-label">Date</label>
                    <input id="slot-date" type="date" name="date" class="form-control dtc-slot-input" min="{{ today()->toDateString() }}" value="{{ old('edit_slot_id') ? '' : old('date') }}" required>
                </div>
                <div class="dtc-slot-field">
                    <label for="slot-start-time" class="dtc-slot-label">Start Time</label>
                    <input id="slot-start-time" type="time" name="start_time" class="form-control dtc-slot-input" value="{{ old('edit_slot_id') ? '' : old('start_time') }}" required>
                </div>
                <div class="dtc-slot-field">
                    <label for="slot-end-time" class="dtc-slot-label">End Time</label>
                    <input id="slot-end-time" type="time" name="end_time" class="form-control dtc-slot-input" value="{{ old('edit_slot_id') ? '' : old('end_time') }}" required>
                </div>
                <div class="dtc-slot-field">
                    <label for="slot-max-bookings" class="dtc-slot-label">Max Bookings</label>
                    <input id="slot-max-bookings" type="number" name="max_bookings" class="form-control dtc-slot-input" value="{{ old('edit_slot_id') ? 5 : old('max_bookings', 5) }}" min="1" max="50" aria-describedby="slot-capacity-hint" required>
                    <small id="slot-capacity-hint" class="dtc-slot-hint">Maximum people who can book this slot (1 to 50).</small>
                </div>
                <button type="submit" class="dtc-btn dtc-btn-primary dtc-slot-add-submit"><i data-lucide="plus" aria-hidden="true"></i> Add Slot</button>
            </form>
        </div>
    </section>

    <section class="card" aria-labelledby="slot-list-title">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center flex-wrap u-gap-15">
                <h2 id="slot-list-title" class="dtc-slot-section-title mb-0">Appointment Slots <span class="u-text-secondary-sm">({{ $slots->total() }})</span></h2>
                <div class="d-flex flex-wrap u-gap-8" role="group" aria-label="Slot period">
                    @foreach(['upcoming' => 'Upcoming', 'past' => 'Past', 'all' => 'All'] as $value => $label)
                        <a href="{{ route('registrar.appointments.slots', array_filter(['period' => $value, 'from' => $filters['from'] ?? null, 'to' => $filters['to'] ?? null])) }}" class="dtc-btn {{ $period === $value ? 'dtc-btn-primary' : 'dtc-btn-secondary' }}" @if($period === $value) aria-current="page" @endif>{{ $label }}</a>
                    @endforeach
                </div>
            </div>
        </div>
        @if($period === 'past')
            <div class="card-body border-bottom">
                <form method="GET" action="{{ route('registrar.appointments.slots') }}" class="form-inline u-gap-15">
                    <input type="hidden" name="period" value="past">
                    <input type="hidden" name="preview_cleanup" value="1">
                    <label for="cleanup-from" class="mb-0">Delete unused slots from</label>
                    <input id="cleanup-from" class="form-control" type="date" name="from" value="{{ $filters['from'] ?? '' }}" required>
                    <label for="cleanup-to" class="mb-0">to</label>
                    <input id="cleanup-to" class="form-control" type="date" name="to" value="{{ $filters['to'] ?? '' }}" required>
                    <button type="submit" class="dtc-btn dtc-btn-secondary">Preview cleanup</button>
                </form>
                @if($cleanup)
                    <div class="alert alert-info mt-3 mb-0" role="status">
                        {{ $cleanup['eligible'] }} unused past slot(s) can be deleted. {{ $cleanup['protected'] }} slot(s) with appointment history will be retained.
                        @if($cleanup['eligible'])
                            <form id="cleanup-slots" method="POST" action="{{ route('registrar.appointments.slots.cleanup') }}" class="d-inline">
                                @csrf @method('DELETE')
                                <input type="hidden" name="review_token" value="{{ $cleanup['token'] }}">
                                <input type="hidden" name="confirmed" value="1">
                                <button type="button" class="dtc-btn dtc-btn-danger ml-2" data-dtc-confirm data-dtc-confirm-tone="danger" data-dtc-confirm-title="Delete unused past slots?" data-dtc-confirm-message="Only the {{ $cleanup['eligible'] }} reviewed slots without appointment history will be deleted. Protected history will remain." data-dtc-confirm-ok="Delete slots" data-dtc-confirm-form="#cleanup-slots">Delete {{ $cleanup['eligible'] }} slot(s)</button>
                            </form>
                        @endif
                    </div>
                @endif
            </div>
        @endif
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table rg-record-table dtc-slots-table mb-0">
                    <caption class="sr-only">Registrar appointment dates, times, capacity, status, and management actions</caption>
                    <thead><tr><th scope="col">Date</th><th scope="col">Time</th><th scope="col">Booked / Max</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead>
                    <tbody>
                    @forelse($slots as $slot)
                        @php
                            $booked = $slot->appointments_count;
                            $max = $slot->max_bookings;
                            $available = max(0, $max - $booked);
                            $now = now('Asia/Manila');
                            $isPast = $slot->date < $now->toDateString() || ($slot->date === $now->toDateString() && $slot->end_time <= $now->format('H:i:s'));
                            $isStarted = $slot->hasStarted();
                            $isFull = $available <= 0;
                            $isClosure = app(\App\Services\AppointmentScheduleService::class)->isClosed($slot->date, $slot->start_time, $slot->end_time);
                            $isClosed = ($slot->status ?? 'open') === 'closed' || $isClosure;
                            $isNearlyFull = !$isFull && ($available / max($max, 1)) <= 0.3;
                            $hasHistory = $slot->history_count > 0 || $slot->lifecycle_history_id;
                        @endphp
                        <tr>
                            <td data-reg-label="Date">
                                <time datetime="{{ $slot->date }}">{{ \Carbon\Carbon::parse($slot->date)->format('M j, Y') }}</time>
                                <small class="dtc-slot-source">{{ $slot->source === 'automatic' ? 'Automatic' : 'Manual' }}</small>
                            </td>
                            <td data-reg-label="Time">{{ \Carbon\Carbon::parse($slot->start_time)->format('g:i A') }} &ndash; {{ \Carbon\Carbon::parse($slot->end_time)->format('g:i A') }}</td>
                            <td data-reg-label="Booked / Max">{{ $booked }} / {{ $max }}</td>
                            <td data-reg-label="Status"><div class="dtc-slot-table-status">
                                @if($isPast)
                                    <x-dtc.status-badge status="Past" variant="secondary" />
                                @elseif($isStarted)
                                    <x-dtc.status-badge status="In progress" variant="warning" />
                                @elseif($isClosed)
                                    <x-dtc.status-badge :status="$isClosure ? 'Office Closed' : 'Closed'" variant="secondary" />
                                @elseif($isFull)
                                    <x-dtc.status-badge status="Full" variant="danger" />
                                @elseif($isNearlyFull)
                                    <x-dtc.status-badge status="Nearly Full" variant="warning" />
                                @else
                                    <x-dtc.status-badge status="Open" variant="success" />
                                @endif
                            </div></td>
                            <td data-reg-label="Actions"><div class="dtc-slot-table-actions">
                                @unless($isStarted)
                                    <form method="POST" action="{{ route('registrar.appointments.slots.status', $slot) }}" id="slot-status-{{ $slot->id }}">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="status" value="{{ ($slot->status ?? 'open') === 'open' ? 'closed' : 'open' }}">
                                        <button class="dtc-btn dtc-btn-secondary" type="button" title="{{ ($slot->status ?? 'open') === 'open' ? 'Close slot' : 'Reopen slot' }}" data-dtc-confirm data-dtc-confirm-tone="neutral" data-dtc-confirm-title="{{ ($slot->status ?? 'open') === 'open' ? 'Close appointment slot?' : 'Reopen appointment slot?' }}" data-dtc-confirm-message="Changing this slot affects future bookings. Existing appointments remain on record." data-dtc-confirm-ok="{{ ($slot->status ?? 'open') === 'open' ? 'Close' : 'Reopen' }}" data-dtc-confirm-form="#slot-status-{{ $slot->id }}"><i data-lucide="{{ ($slot->status ?? 'open') === 'open' ? 'lock' : 'lock-open' }}"></i> {{ ($slot->status ?? 'open') === 'open' ? 'Close' : 'Open' }}</button>
                                    </form>
                                    <button type="button"
                                        class="dtc-btn dtc-btn-secondary dtc-slot-edit-btn"
                                        title="Edit slot"
                                        data-slot-id="{{ $slot->id }}"
                                        data-slot-date="{{ $slot->date }}"
                                        data-slot-start="{{ \Carbon\Carbon::parse($slot->start_time)->format('H:i') }}"
                                        data-slot-end="{{ \Carbon\Carbon::parse($slot->end_time)->format('H:i') }}"
                                        data-slot-max="{{ $slot->max_bookings }}"
                                        data-slot-booked="{{ $booked }}"
                                        data-slot-url="{{ route('registrar.appointments.slots.update', $slot) }}">
                                        <i data-lucide="pencil" aria-hidden="true"></i> Edit
                                    </button>
                                @else
                                    <span class="u-text-secondary-sm">Read-only</span>
                                @endunless

                                @if($hasHistory)
                                    <span class="u-text-secondary-sm">History retained</span>
                                @else
                                    <form id="del-slot-{{ $slot->id }}"
                                      method="POST"
                                      action="{{ route('registrar.appointments.slots.delete', $slot) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button"
                                            class="dtc-btn dtc-btn-danger"
                                            title="Delete slot"
                                            data-dtc-confirm
                                            data-dtc-confirm-title="Delete appointment slot?"
                                            data-dtc-confirm-message="Delete this unused slot? Slots with appointment history are protected from deletion."
                                            data-dtc-confirm-ok="Delete"
                                            data-dtc-confirm-tone="danger"
                                            data-dtc-confirm-form="#del-slot-{{ $slot->id }}">
                                        <i data-lucide="trash-2" aria-hidden="true"></i> Delete
                                    </button>
                                    </form>
                                @endif
                            </div></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="dtc-slot-empty">No slots yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer u-panel-footer">
            <div class="d-flex justify-content-between align-items-center flex-wrap u-gap-15">
                <small class="u-text-secondary">Showing {{ $slots->firstItem() ?? 0 }} to {{ $slots->lastItem() ?? 0 }} of {{ $slots->total() }} slots</small>
                @if($slots->hasPages())<div>{{ $slots->onEachSide(1)->links('pagination::bootstrap-4') }}</div>@endif
            </div>
        </div>
    </section>
    <a class="dtc-btn dtc-btn-secondary" href="{{ route('registrar.appointments.schedule') }}"><i data-lucide="calendar-cog" aria-hidden="true"></i> Schedule settings and office closures <i data-lucide="chevron-right" aria-hidden="true"></i></a>

<div class="modal fade" id="editSlotModal" tabindex="-1" role="dialog" aria-labelledby="editSlotModalLabel" aria-modal="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
            <form class="modal-content dtc-slot-modal-content" method="POST" id="editSlotForm" action="">
                @csrf
                @method('PUT')
                <div class="modal-header dtc-slot-modal-header">
                    <div class="dtc-modal-header-icon dtc-slot-modal-header-icon">
                        <i data-lucide="pencil" aria-hidden="true"></i>
                    </div>
                    <div class="dtc-modal-header-text">
                        <h5 class="modal-title dtc-slot-modal-title" id="editSlotModalLabel">Edit Slot</h5>
                        <p class="dtc-slot-modal-sub">Update the slot's date, time, or capacity</p>
                    </div>
                    <button type="button" class="dtc-confirm-close ml-auto" data-dismiss="modal" aria-label="Close">
                        <i data-lucide="x"></i>
                    </button>
                </div>
                <div class="modal-body">
                    <div id="editSlotErrors" class="alert alert-danger py-2 px-3 mb-3" role="alert" style="font-size:13px; display:none;">{{ $errors->first() }}</div>

                    <div class="form-group">
                        <label for="edit_date" class="dtc-slot-label">Date</label>
                        <input type="date" name="date" id="edit_date" class="form-control dtc-slot-input" required>
                    </div>
                    <div class="row">
                        <div class="col-12 col-sm-6">
                            <div class="form-group">
                                <label for="edit_start_time" class="dtc-slot-label">Start Time</label>
                                <input type="time" name="start_time" id="edit_start_time" class="form-control dtc-slot-input" required>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <div class="form-group">
                                <label for="edit_end_time" class="dtc-slot-label">End Time</label>
                                <input type="time" name="end_time" id="edit_end_time" class="form-control dtc-slot-input" required>
                            </div>
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label for="edit_max_bookings" class="dtc-slot-label">Max Bookings</label>
                        <input type="number" name="max_bookings" id="edit_max_bookings"
                               class="form-control dtc-slot-input" min="1" max="50" aria-describedby="edit_max_hint" required>
                        <small class="dtc-slot-hint" id="edit_max_hint">Maximum students that can book this slot</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="dtc-btn dtc-btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="dtc-btn dtc-btn-primary">
                        <i data-lucide="save" aria-hidden="true"></i> Save Changes
                    </button>
                </div>
            </form>
    </div>
</div>
</div>
@endsection

@section('css')
    <link rel="stylesheet" href="{{ asset('css/registrar-slots.css') }}?v={{ filemtime(public_path('css/registrar-slots.css')) }}">
@endsection

@section('js')
<script>
(function () {
    // Restore the edit dialog after a rejected update.
    @if($errors->any() && old('edit_slot_id'))
    $(document).ready(function () {
        var button = document.querySelector('.dtc-slot-edit-btn[data-slot-id="{{ old('edit_slot_id') }}"]');
        if (button) { button.click(); document.getElementById('edit_date').value = @json(old('date')); document.getElementById('edit_start_time').value = @json(old('start_time')); document.getElementById('edit_end_time').value = @json(old('end_time')); document.getElementById('edit_max_bookings').value = @json(old('max_bookings')); document.getElementById('editSlotErrors').style.display = 'block'; }
    });
    @endif

    // Edit slot modal: populate fields and fix focus
    var lastEditTrigger = null;

    document.querySelectorAll('.dtc-slot-edit-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            lastEditTrigger = btn;

            var url    = btn.dataset.slotUrl;
            var date   = btn.dataset.slotDate;
            var start  = btn.dataset.slotStart;
            var end    = btn.dataset.slotEnd;
            var max    = btn.dataset.slotMax;
            var booked = parseInt(btn.dataset.slotBooked, 10);

            document.getElementById('editSlotForm').action         = url;
            document.getElementById('edit_date').value             = date;
            document.getElementById('edit_start_time').value       = start;
            document.getElementById('edit_end_time').value         = end;
            document.getElementById('edit_max_bookings').value     = max;
            document.getElementById('edit_max_bookings').min       = booked || 1;

            var hint = document.getElementById('edit_max_hint');
            if (booked > 0) {
                hint.textContent = booked + ' student' + (booked !== 1 ? 's' : '') + ' already booked - minimum is ' + booked + '.';
                hint.style.color = 'var(--dtc-accent)';
            } else {
                hint.textContent = 'Maximum students that can book this slot';
                hint.style.color = '';
            }

            document.getElementById('editSlotErrors').style.display = 'none';
            $('#editSlotModal').modal('show');
        });
    });

    // Return focus to trigger after modal closes - prevents aria-hidden warning.
    $('#editSlotModal').on('hidden.bs.modal', function () {
        if (lastEditTrigger) {
            lastEditTrigger.focus();
            lastEditTrigger = null;
        }
    });
})();
</script>
@endsection
