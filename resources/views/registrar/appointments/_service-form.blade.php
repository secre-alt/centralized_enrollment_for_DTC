@php
    $editing = $service !== null;
    $formKey = $editing ? 'service-'.$service->id : 'create';
    $useOld = $errors->any() && old('form_context') === $formKey;
    $prefix = $editing ? 'service-'.$service->id : 'new-service';
    $roles = $useOld ? old('eligible_roles', []) : ($service->eligible_roles ?? []);
    $isActive = $useOld ? (string) old('is_active') === '1' : (bool) ($service->is_active ?? false);
    $requiresApproval = $useOld ? (string) old('requires_approval') === '1' : (bool) ($service->requires_approval ?? true);
@endphp
<form method="POST" action="{{ $editing ? route('registrar.appointments.services.update', $service) : route('registrar.appointments.services.store') }}" class="rg-service-form">
    @csrf
    @if($editing) @method('PUT') @endif
    <input type="hidden" name="form_context" value="{{ $formKey }}">

    <div class="rg-service-form-heading">
        <h3>{{ $editing ? 'Edit service' : 'New appointment service' }}</h3>
        <p>{{ $editing ? 'Changes to visibility and booking rules apply to future requests.' : 'New services start as drafts until you make them active.' }}</p>
    </div>

    <div class="rg-service-form-first-row">
        <div class="form-group">
            <label for="{{ $prefix }}-name">Service name <span class="rg-service-required">Required</span></label>
            <input id="{{ $prefix }}-name" class="form-control @if($useOld && $errors->has('name')) is-invalid @endif" name="name" value="{{ $useOld ? old('name') : ($service->name ?? '') }}" maxlength="160" required>
            @if($useOld && $errors->has('name'))<div class="invalid-feedback">{{ $errors->first('name') }}</div>@endif
        </div>
        <div class="form-group">
            <label for="{{ $prefix }}-order">Display order</label>
            <input id="{{ $prefix }}-order" class="form-control @if($useOld && $errors->has('sort_order')) is-invalid @endif" type="number" name="sort_order" min="0" max="65535" value="{{ $useOld ? old('sort_order') : ($service->sort_order ?? 10) }}" required>
            <small class="form-text text-muted">Lower numbers appear first.</small>
            @if($useOld && $errors->has('sort_order'))<div class="invalid-feedback d-block">{{ $errors->first('sort_order') }}</div>@endif
        </div>
    </div>

    <div class="rg-service-form-copy">
        <div class="form-group">
            <label for="{{ $prefix }}-description">Service description <span class="rg-service-optional">Optional</span></label>
            <textarea id="{{ $prefix }}-description" class="form-control @if($useOld && $errors->has('description')) is-invalid @endif" name="description" maxlength="2000" rows="2">{{ $useOld ? old('description') : ($service->description ?? '') }}</textarea>
            <small class="form-text text-muted">Shown when someone chooses a service.</small>
            @if($useOld && $errors->has('description'))<div class="invalid-feedback d-block">{{ $errors->first('description') }}</div>@endif
        </div>
        <div class="form-group">
            <label for="{{ $prefix }}-instructions">What to bring or prepare <span class="rg-service-optional">Optional</span></label>
            <textarea id="{{ $prefix }}-instructions" class="form-control @if($useOld && $errors->has('instructions')) is-invalid @endif" name="instructions" maxlength="4000" rows="2">{{ $useOld ? old('instructions') : ($service->instructions ?? '') }}</textarea>
            <small class="form-text text-muted">Shown alongside the service description during booking.</small>
            @if($useOld && $errors->has('instructions'))<div class="invalid-feedback d-block">{{ $errors->first('instructions') }}</div>@endif
        </div>
    </div>

    <div class="rg-service-form-rules">
        <fieldset class="rg-service-fieldset @if($useOld && ($errors->has('eligible_roles') || $errors->has('eligible_roles.*'))) is-invalid @endif" @if($useOld && ($errors->has('eligible_roles') || $errors->has('eligible_roles.*'))) tabindex="-1" @endif>
            <legend>Who can book</legend>
            <p>Select at least one role before making the service active.</p>
            <div class="rg-service-role-options">
                @foreach(['student' => 'Students', 'alumni' => 'Alumni', 'new_applicant' => 'Applicants'] as $role => $label)
                    <label><input type="checkbox" name="eligible_roles[]" value="{{ $role }}" @checked(in_array($role, $roles, true))> {{ $label }}</label>
                @endforeach
            </div>
            @if($useOld && ($errors->has('eligible_roles') || $errors->has('eligible_roles.*')))<div class="text-danger small mt-2">{{ $errors->first('eligible_roles') ?: $errors->first('eligible_roles.*') }}</div>@endif
        </fieldset>
        <div class="rg-service-settings">
            <div class="rg-service-setting">
                <input type="hidden" name="requires_approval" value="0">
                <label><input type="checkbox" name="requires_approval" value="1" @checked($requiresApproval)> Registrar confirmation required</label>
                <p>When off, eligible bookings are confirmed automatically.</p>
                @if($useOld && $errors->has('requires_approval'))<div class="text-danger small">{{ $errors->first('requires_approval') }}</div>@endif
            </div>
            <div class="rg-service-setting">
                <input type="hidden" name="is_active" value="0">
                <label><input type="checkbox" name="is_active" value="1" @checked($isActive)> Active and bookable</label>
                <p>Visible in the selected roles' booking page. An open appointment time is still needed to book.</p>
                @if($useOld && $errors->has('is_active'))<div class="text-danger small">{{ $errors->first('is_active') }}</div>@endif
            </div>
        </div>
    </div>

    <div class="rg-service-form-actions">
        <button class="btn btn-primary" type="submit">{{ $editing ? 'Save changes' : 'Create service' }}</button>
        <button class="btn btn-outline-secondary" type="button" data-toggle="collapse" data-target="#{{ $editing ? 'service-editor-'.$service->id : 'create-service' }}" aria-controls="{{ $editing ? 'service-editor-'.$service->id : 'create-service' }}">Close</button>
    </div>
</form>
