<div class="dp dp--compact dtc-advising-slot-picker" data-advising-slot-picker>
    <div>
        <span class="dp-label" id="advising-date-label">Available dates</span>
        <div class="dp-rail" role="radiogroup" aria-labelledby="advising-date-label" data-advising-date-rail>
            @foreach($slotDays as $date => $daySlots)
                @php $day = \Carbon\Carbon::parse($date); @endphp
                <label class="dp-day">
                    <input class="dp-input dr-visually-hidden" type="radio" name="appointment_date" value="{{ $date }}" @checked($selectedAppointmentDate === $date)>
                    <span class="dp-day-wd">{{ $day->format('D') }}</span>
                    <span class="dp-day-num">{{ $day->format('j') }}</span>
                    <span class="dp-day-mo">{{ $day->format('M') }}</span>
                    <span class="dp-day-count">{{ $daySlots->count() }} {{ \Illuminate\Support\Str::plural('time', $daySlots->count()) }}</span>
                </label>
            @endforeach
        </div>
    </div>
    <div class="dp-times" aria-live="polite">
        @foreach($slotDays as $date => $daySlots)
            @php $day = \Carbon\Carbon::parse($date); @endphp
            <div class="dp-panel" data-advising-date-panel="{{ $date }}" @if($selectedAppointmentDate !== $date) hidden @endif>
                <h3 class="dp-panel-title">{{ $day->format('l, F j') }} <span class="dp-count">{{ $daySlots->count() }} {{ \Illuminate\Support\Str::plural('time', $daySlots->count()) }}</span></h3>
                <div class="dp-grid">
                    @foreach($daySlots as $slot)
                        @php $start = \Carbon\Carbon::parse($slot->start_time)->format('g:i A'); $end = \Carbon\Carbon::parse($slot->end_time)->format('g:i A'); @endphp
                        <label class="dp-time">
                            <input class="dp-input dr-visually-hidden" type="radio" name="appointment_slot_id" value="{{ $slot->id }}" data-date="{{ $day->format('D, M j, Y') }}" data-time="{{ $start }} to {{ $end }}" @checked((string) $selectedSlotId === (string) $slot->id) @if($selectedAppointmentDate === $date && $loop->first) required @endif>
                            <span class="dp-time-start">{{ $start }}</span>
                            <span class="dp-time-end">to {{ $end }}</span>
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
