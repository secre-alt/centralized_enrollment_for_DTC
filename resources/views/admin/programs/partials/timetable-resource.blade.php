@php
    $resourceHasOldInput = $errors->any() && old('kind') === $resourceKind && (string) old('id', '') === (string) ($resource?->id ?? '');
    $resourceConfig = $resource?->configuration ?? [];
    if ($resourceHasOldInput) $resourceConfig = array_merge($resourceConfig, old());
    $resourceKey = $resource ? (string) $resource->id : 'new-'.$resourceKind;
    $resourceLocked = $resource && in_array((string) $resource->id, $lockedTimetableResources, true);
@endphp
<form method="POST" action="{{ route('admin.timetables.resources') }}" class="tt-resource-form">
    @csrf
    <input type="hidden" name="_timetable_form" value="1">
    <input type="hidden" name="kind" value="{{ $resourceKind }}">
    <input type="hidden" name="id" value="{{ $resource?->id }}">
    <input type="hidden" name="timetable" value="{{ $timetableDraft?->id }}">
    @if($resourceHasOldInput)<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @if($resourceLocked)<p class="tt-notice">Read only: used by a published timetable. Published resource details cannot be amended here.</p>@endif
    <fieldset @disabled($resourceLocked)>
    @if($resourceKind === 'instructor')<h6 class="tt-resource-section-title">Instructor details</h6>@endif
    <div class="tt-grid {{ $resourceKind === 'room' ? 'tt-resource-fields-room' : 'tt-resource-fields-instructor' }}">
        <label for="tt-name-{{ $resourceKey }}">{{ $resourceKind === 'room' ? 'Room name' : 'Instructor name' }}
            <input id="tt-name-{{ $resourceKey }}" name="name" class="form-control" value="{{ $resourceHasOldInput ? old('name') : $resource?->name }}" maxlength="50" required placeholder="{{ $resourceKind === 'room' ? 'e.g. 1T or COMPLAB' : 'Full name' }}">
        </label>
        @if($resourceKind === 'room')
            <label for="tt-capacity-{{ $resourceKey }}">Seat capacity
                <input id="tt-capacity-{{ $resourceKey }}" name="capacity" class="form-control" type="number" min="1" max="1000" value="{{ $resourceConfig['capacity'] ?? '' }}" required>
            </label>
            <label for="tt-facility-{{ $resourceKey }}">Facility
                <select id="tt-facility-{{ $resourceKey }}" name="facility" class="form-control">
                    @foreach(\App\Services\TimetableService::FACILITIES as $facility)
                        <option value="{{ $facility }}" @selected(($resourceConfig['facility'] ?? '') === $facility)>{{ ucwords(str_replace('_', ' ', $facility)) }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        <label for="tt-active-{{ $resourceKey }}">Status
            <select id="tt-active-{{ $resourceKey }}" name="active" class="form-control">
                <option value="1" @selected($resourceConfig['active'] ?? true)>Active</option>
                <option value="0" @selected(isset($resourceConfig['active']) && !$resourceConfig['active'])>Inactive</option>
            </select>
        </label>
    </div>
    @if($resourceKind === 'instructor')
        <div class="tt-availability-heading">
            <div><h6>Weekly availability</h6><p class="tt-help">Add one or more time ranges for each teaching day. Leave unavailable days blank. The generator preserves the noon–1 PM lunch break.</p></div>
        </div>
        <div class="tt-availability">
            @foreach(\App\Services\TimetableService::DAYS as $day)
                @php
                    $windows = $resourceConfig['availability'][$day] ?? [];
                    $windows = is_array($windows) ? $windows : [];
                    $windows = isset($windows['start']) || isset($windows['end']) ? [$windows] : $windows;
                    $windows = array_values(array_filter($windows, 'is_array')) ?: [['start' => '', 'end' => '']];
                @endphp
                <fieldset data-availability-day="{{ $day }}">
                    <legend>{{ ['MO'=>'Monday','TU'=>'Tuesday','WE'=>'Wednesday','TH'=>'Thursday','FR'=>'Friday','SA'=>'Saturday','SU'=>'Sunday'][$day] }}</legend>
                    <div data-availability-ranges>
                    @foreach($windows as $index => $window)
                        <div class="tt-availability-range" data-availability-range>
                            <label>From<input type="time" class="form-control" name="availability[{{ $day }}][{{ $index }}][start]" value="{{ $window['start'] ?? '' }}"></label>
                            <label>Until<input type="time" class="form-control" name="availability[{{ $day }}][{{ $index }}][end]" value="{{ $window['end'] ?? '' }}"></label>
                            <button type="button" class="dtc-icon-btn tt-remove-range" data-remove-range aria-label="Remove {{ strtolower(['MO'=>'Monday','TU'=>'Tuesday','WE'=>'Wednesday','TH'=>'Thursday','FR'=>'Friday','SA'=>'Saturday','SU'=>'Sunday'][$day]) }} time range" title="Remove time range"><i data-lucide="x" aria-hidden="true"></i></button>
                        </div>
                    @endforeach
                    </div>
                    <button type="button" class="tt-add-range" data-add-range><i data-lucide="plus" aria-hidden="true"></i> Add time</button>
                </fieldset>
            @endforeach
        </div>
    @endif
    @unless($resourceLocked)<div class="tt-actions"><button class="dtc-btn dtc-btn-secondary" type="submit">Save {{ $resourceKind }}</button></div>@endunless
    </fieldset>
</form>
