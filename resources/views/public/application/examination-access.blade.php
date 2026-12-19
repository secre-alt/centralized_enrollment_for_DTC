@extends('layouts.public')
@section('title', 'Entrance examination access')
@section('styles')
<link rel="stylesheet" href="{{ asset('css/application-wizard.css') }}?v={{ filemtime(public_path('css/application-wizard.css')) }}">
<link rel="stylesheet" href="{{ asset('css/entrance-examination.css') }}?v={{ filemtime(public_path('css/entrance-examination.css')) }}">
@endsection
@section('content')
<div class="container status-lookup-page exam-public">
    <header class="app-wizard-intro"><h1>Entrance examination access</h1></header>
    <div class="wiz-panel status-result-card"><div class="wiz-panel-body">
        @if($token)
        <p>Continue to view your examination appointment and released result. No portal sign-in is needed.</p>
        <form method="POST" action="{{ route('public.examination.exchange') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <button class="wiz-btn wiz-btn--primary" type="submit">Continue to examination</button>
        </form>
        @else
            <p role="status">This examination link has expired, has already been used, or is unavailable. Check your application status to request a current private link.</p>
            <a class="wiz-btn wiz-btn--primary" href="{{ route('public.application.status.form') }}">Check application status</a>
        @endif
    </div></div>
</div>
@endsection
