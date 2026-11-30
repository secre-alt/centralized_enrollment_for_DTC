@extends('adminlte::page')
@include('partials.navbar')

@section('title', 'Settings')

@section('content_header')
    <div class="dtc-page-header">
        <div>
            <h4 class="mb-0 font-weight-bold u-text" >Settings</h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 p-0">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"  class="u-text-secondary">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Settings</li>
                </ol>
            </nav>
        </div>

        <button type="submit" form="general-settings-form" class="btn btn-primary">
            <i data-lucide="save" class="mr-1"></i> Save changes
        </button>
    </div>
@endsection

@section('content')
<div class="row admin-settings-page">

    {{-- ══ General Settings panels ═════════════════════════════ --}}
    <div class="col-12">


        <form id="general-settings-form" method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="row">
                {{-- Institution Information --}}
                <div class="col-lg-7 mb-3">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="settings-section-title">
                                <div class="settings-section-icon is-primary">
                                    <i data-lucide="landmark"></i>
                                </div>
                                <h3>Institution Information</h3>
                            </div>

                            <div class="form-group">
                                <label for="admin-settings-general-institution-name-1">Institution Name</label>
                                <input id="admin-settings-general-institution-name-1" type="text" name="institution_name" class="form-control @error('institution_name') is-invalid @enderror" @error('institution_name') aria-invalid="true" aria-describedby="institution_name-error" @enderror
                                       value="{{ old('institution_name', $settings->institution_name ?? 'Danao Technological College') }}">
                                @error('institution_name')<span class="invalid-feedback" id="institution_name-error">{{ $message }}</span>@enderror
                            </div>

                            <div class="form-group">
                                <label for="admin-settings-general-system-name-2">System Name</label>
                                <input id="admin-settings-general-system-name-2" type="text" name="system_name" class="form-control @error('system_name') is-invalid @enderror" @error('system_name') aria-invalid="true" aria-describedby="system_name-error" @enderror
                                       value="{{ old('system_name', $settings->system_name ?? 'DTC Enrollment Management System (EMS)') }}">
                                @error('system_name')<span class="invalid-feedback" id="system_name-error">{{ $message }}</span>@enderror
                            </div>

                            <div class="form-group">
                                <label for="admin-settings-general-tagline-3">Tagline</label>
                                <input id="admin-settings-general-tagline-3" type="text" name="tagline" class="form-control @error('tagline') is-invalid @enderror" @error('tagline') aria-invalid="true" aria-describedby="tagline-error" @enderror
                                       value="{{ old('tagline', $settings->tagline ?? 'Excellence in Education, Service to the Community.') }}">
                                @error('tagline')<span class="invalid-feedback" id="tagline-error">{{ $message }}</span>@enderror
                            </div>

                            <div class="form-group">
                                <label for="admin-settings-general-address-4">Address</label>
                                <input id="admin-settings-general-address-4" type="text" name="address" class="form-control @error('address') is-invalid @enderror" @error('address') aria-invalid="true" aria-describedby="address-error" @enderror
                                       value="{{ old('address', $settings->address ?? 'Sta. Rosa St., Danao City, Cebu, Philippines') }}">
                                @error('address')<span class="invalid-feedback" id="address-error">{{ $message }}</span>@enderror
                            </div>
                            <h4 class="h6 mt-4">Registrar contact</h4>
                            <p class="text-muted small">Shown to students and alumni who need help with their booking. Leave unavailable details blank.</p>
                            @foreach(['registrar_email' => 'Registrar email', 'registrar_phone' => 'Phone number', 'registrar_office' => 'Office location', 'registrar_hours' => 'Office hours'] as $contactKey => $contactLabel)
                                <div class="form-group">
                                    <label for="{{ $contactKey }}">{{ $contactLabel }}</label>
                                    <input id="{{ $contactKey }}" name="{{ $contactKey }}" type="{{ $contactKey === 'registrar_email' ? 'email' : 'text' }}" class="form-control @error($contactKey) is-invalid @enderror" maxlength="{{ $contactKey === 'registrar_phone' ? 100 : 255 }}" value="{{ old($contactKey, $settings->{$contactKey} ?? '') }}">
                                    @error($contactKey)<span class="invalid-feedback">{{ $message }}</span>@enderror
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- System Logo & Favicon --}}
                <div class="col-lg-5 mb-3">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="settings-section-title">
                                <div class="settings-section-icon is-warning">
                                    <i data-lucide="image"></i>
                                </div>
                                <h3>System Logo &amp; Favicon</h3>
                            </div>

                            <label class="mb-2" for="settings-general-logo">System Logo</label>
                            <div class="d-flex align-items-center" style="gap:16px; margin-bottom:20px;">
                                <div class="settings-upload-box">
                                    <img src="{{ $settings->logo_url ?? asset('images/DTC-LOGO.webp') }}" alt="System Logo">
                                </div>
                                <div>
                                    <div style="font-size:12px; color:var(--dtc-text-muted); margin-bottom:8px;">
                                        Recommended size:<br>512 x 512px (PNG)
                                    </div>
                                    <div class="d-flex flex-wrap u-gap-8"><label class="btn btn-secondary settings-upload-trigger" style="cursor:pointer;">
                                        <i data-lucide="arrow-up" class="mr-1"></i> Change Logo
                                        <input type="file" id="settings-general-logo" name="logo" accept="image/png" class="settings-file-input">
                                        @error('logo')<span class="settings-upload-error" role="alert">{{ $message }}</span>@enderror
                                    </label>
                                    <button type="button" class="btn btn-outline-danger dtc-remove-logo">
                                        <i data-lucide="trash-2" class="mr-1"></i> Remove
                                    </button></div>
                                </div>
                            </div>

                            <label class="mb-2" for="settings-general-favicon">Favicon</label>
                            <div class="d-flex align-items-center" style="gap:16px;">
                                <div class="settings-upload-box" style="max-width:64px;">
                                    <img src="{{ $settings->favicon_url ?? asset('images/DTC-LOGO.webp') }}" alt="Favicon">
                                </div>
                                <div>
                                    <div style="font-size:12px; color:var(--dtc-text-muted); margin-bottom:8px;">
                                        Recommended size:<br>32 x 32px (PNG)
                                    </div>
                                    <div class="d-flex flex-wrap u-gap-8"><label class="btn btn-secondary settings-upload-trigger" style="cursor:pointer;">
                                        <i data-lucide="arrow-up" class="mr-1"></i> Change Favicon
                                        <input type="file" id="settings-general-favicon" name="favicon" accept="image/png" class="settings-file-input">
                                        @error('favicon')<span class="settings-upload-error" role="alert">{{ $message }}</span>@enderror
                                    </label>
                                    <button type="button" class="btn btn-outline-danger dtc-remove-favicon">
                                        <i data-lucide="trash-2" class="mr-1"></i> Remove
                                    </button></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- System Preferences --}}
                <div class="col-lg-7 mb-3">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="settings-section-title">
                                <div class="settings-section-icon is-success">
                                    <i data-lucide="sliders-horizontal"></i>
                                </div>
                                <h3>System Preferences</h3>
                            </div>

                            <div class="form-group">
                                <label for="admin-settings-general-default-language-5">Default Language</label>
                                <div  class="u-text-xs-hint">Select the default system language.</div>
                                <select id="admin-settings-general-default-language-5" name="default_language" class="form-control @error('default_language') is-invalid @enderror" @error('default_language') aria-invalid="true" aria-describedby="default_language-error" @enderror>
                                    <option value="en" {{ ($settings->default_language ?? 'en') === 'en' ? 'selected' : '' }}>English</option>
                                    <option value="fil" {{ ($settings->default_language ?? '') === 'fil' ? 'selected' : '' }}>Filipino</option>
                                </select>
                                @error('default_language')<span class="invalid-feedback" id="default_language-error">{{ $message }}</span>@enderror
                            </div>

                            <div class="form-group">
                                <label for="admin-settings-general-default-timezone-6">Default Timezone</label>
                                <div  class="u-text-xs-hint">Select the default timezone.</div>
                                <select id="admin-settings-general-default-timezone-6" name="default_timezone" class="form-control @error('default_timezone') is-invalid @enderror" @error('default_timezone') aria-invalid="true" aria-describedby="default_timezone-error" @enderror>
                                    <option value="Asia/Manila" {{ ($settings->default_timezone ?? 'Asia/Manila') === 'Asia/Manila' ? 'selected' : '' }}>(GMT+08:00) Asia/Manila</option>
                                </select>
                                @error('default_timezone')<span class="invalid-feedback" id="default_timezone-error">{{ $message }}</span>@enderror
                            </div>

                            <div class="form-group">
                                <label for="admin-settings-general-date-format-7">Date Format</label>
                                <div  class="u-text-xs-hint">Choose the default date format.</div>
                                <select id="admin-settings-general-date-format-7" name="date_format" class="form-control @error('date_format') is-invalid @enderror" @error('date_format') aria-invalid="true" aria-describedby="date_format-error" @enderror>
                                    <option value="m/d/Y"  {{ ($settings->date_format ?? 'm/d/Y')  === 'm/d/Y'  ? 'selected' : '' }}>MM/DD/YYYY</option>
                                    <option value="d/m/Y"  {{ ($settings->date_format ?? '')        === 'd/m/Y'  ? 'selected' : '' }}>DD/MM/YYYY</option>
                                    <option value="Y-m-d"  {{ ($settings->date_format ?? '')        === 'Y-m-d'  ? 'selected' : '' }}>YYYY-MM-DD</option>
                                </select>
                                @error('date_format')<span class="invalid-feedback" id="date_format-error">{{ $message }}</span>@enderror
                            </div>

                            <div class="form-group">
                                <label for="admin-settings-general-time-format-8">Time Format</label>
                                <div  class="u-text-xs-hint">Choose the default time format.</div>
                                <select id="admin-settings-general-time-format-8" name="time_format" class="form-control @error('time_format') is-invalid @enderror" @error('time_format') aria-invalid="true" aria-describedby="time_format-error" @enderror>
                                    <option value="12" {{ ($settings->time_format ?? '12') === '12' ? 'selected' : '' }}>12-hour (AM/PM)</option>
                                    <option value="24" {{ ($settings->time_format ?? '')   === '24' ? 'selected' : '' }}>24-hour</option>
                                </select>
                                @error('time_format')<span class="invalid-feedback" id="time_format-error">{{ $message }}</span>@enderror
                            </div>

                            <div class="form-group mb-0">
                                <label for="admin-settings-general-items-per-page-9">Items Per Page</label>
                                <div  class="u-text-xs-hint">Set default number of items in tables.</div>
                                <select id="admin-settings-general-items-per-page-9" name="items_per_page" class="form-control @error('items_per_page') is-invalid @enderror" @error('items_per_page') aria-invalid="true" aria-describedby="items_per_page-error" @enderror>
                                    @foreach (['10', '25', '50', '100'] as $n)
                                        <option value="{{ $n }}" {{ ($settings->items_per_page ?? '10') === $n ? 'selected' : '' }}>{{ $n }}</option>
                                    @endforeach
                                </select>
                                @error('items_per_page')<span class="invalid-feedback" id="items_per_page-error">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- System Information (read-only) --}}
                <div class="col-lg-5 mb-3">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="settings-section-title">
                                <div class="settings-section-icon is-purple">
                                    <i data-lucide="info"></i>
                                </div>
                                <h3>System Information</h3>
                            </div>

                            <div class="settings-info-row">
                                <span class="label">Current Version</span>
                                <span class="value">{{ $systemInfo['version'] ?? 'v1.0.0' }}</span>
                            </div>
                            <div class="settings-info-row">
                                <span class="label">Environment</span>
                                <span class="badge badge-success">{{ ucfirst(app()->environment()) }}</span>
                            </div>
                            <div class="settings-info-row">
                                <span class="label">Last Updated</span>
                                <span class="value">{{ $systemInfo['last_updated'] ?? now()->format('M d, Y h:i A') }}</span>
                            </div>
                            <div class="settings-info-row">
                                <span class="label">Database</span>
                                <span class="value">{{ $systemInfo['database'] ?? 'MySQL' }}</span>
                            </div>
                            <div class="settings-info-row">
                                <span class="label">PHP Version</span>
                                <span class="value">{{ PHP_VERSION }}</span>
                            </div>
                            <div class="settings-info-row">
                                <span class="label">Server</span>
                                <span class="value">{{ $_SERVER['SERVER_SOFTWARE'] ?? 'Apache' }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Maintenance Mode --}}
                <div class="col-12">
                    <div class="card">
                        <div class="card-body settings-toggle-row d-flex align-items-center justify-content-between flex-wrap" style="gap:16px;">
                            <div class="d-flex align-items-center" style="gap:14px;">
                                <div class="settings-section-icon is-warning">
                                    <i data-lucide="wrench"></i>
                                </div>
                                <div>
                                    <h3 style="font-size:15px; font-weight:600; color:var(--dtc-text); margin:0;">Maintenance Mode</h3>
                                    <p style="font-size:12px; color:var(--dtc-text-secondary); margin:2px 0 0; max-width:520px;">
                                        Enable maintenance mode to restrict access to the system while performing updates.
                                        Only administrators will be able to access the system.
                                    </p>
                                </div>
                            </div>

                            <label class="dtc-toggle">
                                <input type="checkbox" aria-label="Maintenance mode" name="maintenance_mode" value="1"
                                       {{ ($settings->maintenance_mode ?? '0') === '1' ? 'checked' : '' }}>
                                <span class="slider"></span>
                            </label>
                        </div>
                    </div>
                </div>

            </div>
        </form>

        {{-- Standalone removal forms (kept outside #general-settings-form to avoid nested <form> tags) --}}
        <form id="remove-logo-form" method="POST" action="{{ route('admin.settings.logo.remove') }}" style="display:none;">
            @csrf
            @method('DELETE')
        </form>
        <form id="remove-favicon-form" method="POST" action="{{ route('admin.settings.favicon.remove') }}" style="display:none;">
            @csrf
            @method('DELETE')
        </form>
    </div>
</div>

@push('css')
<style>
/* Disabled (coming soon) tab items */
.settings-tab-disabled {
    opacity: 0.45;
    cursor: not-allowed;
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 12px 14px;
    border-radius: 12px;
    margin-bottom: 4px;
}
</style>
@endpush

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    /* Route the media removal buttons through the shared DTC confirm modal.
       We set data-dtc-confirm attributes at runtime so the logo/favicon
       buttons are already in the DOM when dtc-feedback.js processes clicks. */
    var logoBtn = document.querySelector('.dtc-remove-logo');
    if (logoBtn) {
        logoBtn.setAttribute('data-dtc-confirm', '');
        logoBtn.setAttribute('data-dtc-confirm-title', 'Remove logo?');
        logoBtn.setAttribute('data-dtc-confirm-message', 'The system logo will be removed and reverted to the default.');
        logoBtn.setAttribute('data-dtc-confirm-ok', 'Remove');
        logoBtn.setAttribute('data-dtc-confirm-tone', 'danger');
        logoBtn.setAttribute('data-dtc-confirm-form', '#remove-logo-form');
    }

    var faviconBtn = document.querySelector('.dtc-remove-favicon');
    if (faviconBtn) {
        faviconBtn.setAttribute('data-dtc-confirm', '');
        faviconBtn.setAttribute('data-dtc-confirm-title', 'Remove favicon?');
        faviconBtn.setAttribute('data-dtc-confirm-message', 'The favicon will be removed and reverted to the default.');
        faviconBtn.setAttribute('data-dtc-confirm-ok', 'Remove');
        faviconBtn.setAttribute('data-dtc-confirm-tone', 'danger');
        faviconBtn.setAttribute('data-dtc-confirm-form', '#remove-favicon-form');
    }
});
</script>
@endpush
@endsection

@push('css')
<link rel="stylesheet" href="{{ asset('css/admin-settings.css') }}?v={{ filemtime(public_path('css/admin-settings.css')) }}">
@endpush
