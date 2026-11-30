@extends('adminlte::page')
@include('partials.navbar')

@section('title', 'Appointment Services')

@section('content_header')
    <x-dtc.page-header title="Appointment services" subtitle="Manage the Registrar consultations available for booking.">
        <x-slot name="actions">
            <button class="btn btn-primary" type="button" data-toggle="collapse" data-target="#create-service" aria-controls="create-service" aria-expanded="{{ $errors->any() && old('form_context') === 'create' ? 'true' : 'false' }}">
                <i class="fas fa-plus mr-1" aria-hidden="true"></i> Add service
            </button>
        </x-slot>
    </x-dtc.page-header>
@stop

@push('css')
<link rel="stylesheet" href="{{ asset('css/registrar-appointments-polish.css') }}">
@endpush

@section('content')
@php($roleLabels = ['student' => 'Students', 'alumni' => 'Alumni', 'new_applicant' => 'Applicants'])
<div class="container-fluid rg-appointment-services" id="service-accordion">
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert">Please review the highlighted fields in the open service form.</div>
    @endif

    <div class="rg-service-guidance">
        <i class="fas fa-info-circle" aria-hidden="true"></i>
        <p>A service appears in a portal when it is <strong>active</strong> and that account's role is selected. Students also need an open time to complete a booking.</p>
    </div>

    <div class="collapse card rg-service-editor {{ $errors->any() && old('form_context') === 'create' ? 'show' : '' }}" id="create-service" data-parent="#service-accordion">
        <div class="card-body">
            @include('registrar.appointments._service-form', ['service' => null])
        </div>
    </div>

    <section aria-labelledby="service-list-title">
        <div class="rg-service-list-heading">
            <div>
                <h2 id="service-list-title">Saved services</h2>
                <p>Review availability and booking rules, or open a service to edit it.</p>
            </div>
            <span>{{ $services->count() }} {{ $services->count() === 1 ? 'service' : 'services' }}</span>
        </div>

        @forelse($services as $service)
            @php($editorOpen = $errors->any() && old('form_context') === 'service-'.$service->id)
            <article class="card rg-service-card" id="service-{{ $service->id }}">
                <div class="card-header rg-service-card-header">
                    <div class="rg-service-card-copy">
                        <div class="rg-service-card-title">
                            <h3>{{ $service->name }}</h3>
                            <span class="rg-service-status {{ $service->is_active ? 'is-active' : 'is-draft' }}">{{ $service->is_active ? 'Active' : 'Draft' }}</span>
                            @if(session('saved_service_id') == $service->id)<span class="rg-service-saved">Saved</span>@endif
                        </div>
                        <div class="rg-service-card-meta">
                            <span><strong>Bookable by</strong> {{ collect($service->eligible_roles ?? [])->map(fn ($role) => $roleLabels[$role] ?? $role)->implode(', ') ?: 'No roles selected' }}</span>
                            <span><strong>Confirmation</strong> {{ $service->requires_approval ? 'Registrar required' : 'Automatic' }}</span>
                            <span><strong>Appointments</strong> {{ $service->appointments_count }}</span>
                        </div>
                    </div>
                    <button class="btn btn-outline-secondary rg-service-edit-button" type="button" data-toggle="collapse" data-target="#service-editor-{{ $service->id }}" aria-controls="service-editor-{{ $service->id }}" aria-expanded="{{ $editorOpen ? 'true' : 'false' }}">Edit service</button>
                </div>
                <div class="collapse rg-service-editor {{ $editorOpen ? 'show' : '' }}" id="service-editor-{{ $service->id }}" data-parent="#service-accordion">
                    <div class="card-body">
                        @include('registrar.appointments._service-form', ['service' => $service])
                    </div>
                </div>
            </article>
        @empty
            <div class="card rg-service-empty"><div class="card-body">No appointment services have been saved yet. Use <strong>Add service</strong> to create one.</div></div>
        @endforelse
    </section>
    <p class="rg-service-history-note">Services remain in appointment history and cannot be deleted.</p>
</div>
@endsection

@if($errors->any() && old('form_context'))
@section('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var editor = document.querySelector('.rg-appointment-services .rg-service-editor.show');
    var field = editor && (editor.querySelector('.is-invalid') || editor.querySelector('[name="name"]'));
    if (field) {
        field.scrollIntoView({ block: 'center' });
        field.focus({ preventScroll: true });
    }
});
</script>
@endsection
@endif
