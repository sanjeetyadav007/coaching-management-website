@extends('layouts.guest')
@section('title', 'Forgot password')
@section('content')
<div class="sos-login-card">
    <div class="sos-login-brand"><span class="sos-brand-mark"><i data-lucide="graduation-cap"></i></span><span class="fs-4 fw-bold">SCHOOL OS</span></div>
    <x-sos-card title="Forgot password" subtitle="Enter your account email and we will send a reset link.">
        @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
        <form action="{{ route('password.email') }}" method="POST">
            @csrf
            <x-sos-input label="Email address" name="email" type="email" required />
            <x-sos-button type="submit" variant="primary" class="w-100 justify-content-center" icon="mail">Send reset link</x-sos-button>
        </form>
        <p class="text-center small mt-3 mb-0"><a href="{{ route('login') }}">Back to sign in</a></p>
    </x-sos-card>
    <p class="text-center text-muted small mt-3">Local mail driver is <code>log</code>: reset links are written to <code>storage/logs/laravel.log</code>.</p>
</div>
@endsection
