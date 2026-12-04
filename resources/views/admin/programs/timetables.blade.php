@extends('adminlte::page')
@include('partials.navbar')

@section('title', 'Timetables')
@section('content_header')
    <x-dtc.page-header title="Timetables" subtitle="Manage schedules, rooms and instructors.">
        <x-slot:actions>
            @php $savedPage = request()->routeIs('admin.timetables.index', 'admin.programs.index'); @endphp
            <a @class(['dtc-btn', 'dtc-btn-primary' => $savedPage, 'dtc-btn-secondary' => !$savedPage]) href="{{ route('admin.timetables.index') }}" @if($savedPage) aria-current="page" @endif>Saved timetables</a>
            <a @class(['dtc-btn', 'dtc-btn-primary' => request()->routeIs('admin.timetables.create'), 'dtc-btn-secondary' => !request()->routeIs('admin.timetables.create')]) href="{{ route('admin.timetables.create') }}" @if(request()->routeIs('admin.timetables.create')) aria-current="page" @endif>Create timetable</a>
            <a @class(['dtc-btn', 'dtc-btn-primary' => request()->routeIs('admin.timetables.manage'), 'dtc-btn-secondary' => !request()->routeIs('admin.timetables.manage')]) href="{{ route('admin.timetables.manage') }}" @if(request()->routeIs('admin.timetables.manage')) aria-current="page" @endif>Manage resources</a>
        </x-slot:actions>
    </x-dtc.page-header>
@endsection
@section('content')
    @if($timetableDraft && !request()->routeIs('admin.timetables.create', 'admin.timetables.manage'))<div class="mb-3"><a href="{{ route('admin.timetables.index') }}" class="btn btn-secondary btn-sm"><i data-lucide="arrow-left" class="mr-1" aria-hidden="true"></i> Back to timetables</a></div>@endif
    @include('admin.programs.partials.timetable')
@endsection
