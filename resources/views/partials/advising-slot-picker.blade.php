@php
    $calendarDates = $slotDays->keys()->sort()->values();
    $calendarStart = \Carbon\CarbonImmutable::parse($calendarDates->first() ?? now('Asia/Manila'))->startOfMonth();
    $calendarEnd = \Carbon\CarbonImmutable::parse($calendarDates->last() ?? $calendarStart)->startOfMonth();
    $selectedAppointmentDate = $slotDays->has($selectedAppointmentDate) ? $selectedAppointmentDate : $calendarDates->first();
    $calendarMonth = substr($selectedAppointmentDate ?? $calendarStart->toDateString(), 0, 7);
    $slotInputName = $slotInputName ?? 'appointment_slot_id';
@endphp
<div class="dp dp--compact dp--calendar dtc-advising-slot-picker" data-advising-slot-picker data-slot-input-name="{{ $slotInputName }}">
    <div class="dp-calendar">
        <div class="dp-head">
            <span class="dp-label" id="advising-date-label">Choose a date</span>
            <div class="dp-nav" aria-label="Calendar navigation">
                <button type="button" data-calendar-prev aria-label="Previous month">&#8249;</button>
                <button type="button" data-calendar-next aria-label="Next month">&#8250;</button>
            </div>
        </div>
        <div class="dp-rail" role="radiogroup" aria-labelledby="advising-date-label" data-advising-date-rail>
            @for($month = $calendarStart; $month->lte($calendarEnd); $month = $month->addMonth())
                <div class="dp-month" data-calendar-month="{{ $month->format('Y-m') }}" @if($month->format('Y-m') !== $calendarMonth) hidden @endif>
                    <h3 class="dp-month-title">{{ $month->format('F Y') }}</h3>
                    <div class="dp-week" aria-hidden="true">
                        @foreach(['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $weekday)<span>{{ $weekday }}</span>@endforeach
                    </div>
                    <div class="dp-month-grid">
                        @for($blank = 0; $blank < $month->dayOfWeek; $blank++)<span aria-hidden="true"></span>@endfor
                        @for($number = 1; $number <= $month->daysInMonth; $number++)
                            @php $day = $month->day($number); $date = $day->toDateString(); $open = $slotDays->has($date); @endphp
                            <label class="dp-day {{ $open ? '' : 'is-full' }}">
                                <input class="dp-input dr-visually-hidden" type="radio" name="appointment_date" value="{{ $date }}" aria-label="{{ $day->format('l, F j, Y') }}{{ $open ? '' : ', no open slots' }}" @checked($selectedAppointmentDate === $date) @disabled(!$open)>
                                <span class="dp-day-num">{{ $number }}</span>
                            </label>
                        @endfor
                    </div>
                </div>
            @endfor
        </div>
        <p class="dp-calendar-help">Gray dates: closed or no open slots. Dark date: selected.</p>
    </div>
    <div class="dp-times" aria-live="polite">
        <h3 class="dp-slots-title">Slots on selected date</h3>
        @if($slotDays->isEmpty())<p class="dp-hint">No open slots. Contact the Registrar.</p>@endif
        @foreach($slotDays as $date => $daySlots)
            @php $day = \Carbon\Carbon::parse($date); @endphp
            <div class="dp-panel" data-advising-date-panel="{{ $date }}" @if($selectedAppointmentDate !== $date) hidden @endif>
                <h3 class="dp-panel-title">{{ $day->format('l, F j') }} <span class="dp-count">{{ $daySlots->count() }} {{ \Illuminate\Support\Str::plural('time', $daySlots->count()) }}</span></h3>
                <div class="dp-grid">
                    @foreach($daySlots as $slot)
                        @php $start = \Carbon\Carbon::parse($slot->start_time)->format('g:i A'); $end = \Carbon\Carbon::parse($slot->end_time)->format('g:i A'); @endphp
                        <label class="dp-time">
                            <input class="dp-input dr-visually-hidden" type="radio" name="{{ $slotInputName }}" value="{{ $slot->id }}" data-date="{{ $day->format('D, M j, Y') }}" data-time="{{ $start }} to {{ $end }}" @checked((string) $selectedSlotId === (string) $slot->id) @if($selectedAppointmentDate === $date && $loop->first) required @endif>
                            <span class="dp-time-start">{{ $start }}</span>
                            <span class="dp-time-end">to {{ $end }}</span>
                            @if($slot->venue ?? null)<span class="dp-time-end exam-session-venue">{{ $slot->venue }}</span>@endif
                            <span class="dp-time-flag">{{ (string) ($currentSlotId ?? '') === (string) $slot->id ? 'Current time' : 'Available' }}</span>
                            <span class="dp-time-check" aria-hidden="true"></span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
    <p class="dp-picked" data-advising-picked aria-live="polite">Choose an open time.</p>
</div>
