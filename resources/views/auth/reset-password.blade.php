@extends('layouts.guest')
@section('title', 'Reset password')
@section('content')
<div class="sos-login-card">
    <div class="sos-login-brand"><span class="sos-brand-mark"><i data-lucide="graduation-cap"></i></span><span class="fs-4 fw-bold">SCHOOL OS</span></div>
    <x-sos-card title="Reset password" subtitle="Choose a new password (min. 8 characters, mixed case + number).">
        <form action="{{ route('password.update') }}" method="POST">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <x-sos-input label="Email address" name="email" type="email" :value="$email" required />
            <x-sos-input label="New password" name="password" type="password" required />
            <x-sos-input label="Confirm new password" name="password_confirmation" type="password" required />
            <x-sos-button type="submit" variant="primary" class="w-100 justify-content-center" icon="key-round">Reset password</x-sos-button>
        </form>
    </x-sos-card>
</div>
@endsection
