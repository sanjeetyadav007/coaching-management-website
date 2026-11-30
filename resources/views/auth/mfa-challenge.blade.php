@extends('layouts.guest')
@section('title', 'Two-factor verification')
@section('content')
<div class="sos-login-card">
    <div class="sos-login-brand"><span class="sos-brand-mark"><i data-lucide="graduation-cap"></i></span><span class="fs-4 fw-bold">SCHOOL OS</span></div>
    <x-sos-card title="Two-factor verification" subtitle="Enter the 6-digit code from your authenticator app, or one of your recovery codes if you lost access to it.">
        <form action="{{ route('mfa.challenge.verify') }}" method="POST">
            @csrf
            <x-sos-input label="Verification code" name="code" type="text" required hint="6 digits, e.g. 123456 — or a recovery code like XXXXX-XXXXX (each recovery code works once)" />
            <x-sos-button type="submit" variant="primary" class="w-100 justify-content-center" icon="shield-check">Verify &amp; sign in</x-sos-button>
        </form>
        <p class="text-center small mt-3 mb-0"><a href="{{ route('login') }}">Cancel</a></p>
    </x-sos-card>
</div>
@endsection
