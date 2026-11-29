@extends('layouts.app')
@section('title', 'Two-factor authentication')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Two-factor authentication']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Two-factor authentication</h1><p class="sos-page-subtitle">Optional TOTP second factor (Google Authenticator, Authy, or any RFC 6238 app). After setup, sign-in asks for a 6-digit code.</p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<div class="row g-3"><div class="col-12 col-lg-6">
<x-sos-card title="Status">
    <p>Status: @if($user->two_factor_enabled)<x-sos-badge variant="success">Enabled</x-sos-badge> since {{ optional($user->two_factor_confirmed_at)->format('d M Y') }}@else<x-sos-badge variant="neutral">Disabled</x-sos-badge>@endif</p>
    @if($user->two_factor_enabled)
        <form action="{{ route('security.mfa.disable') }}" method="POST">
            @csrf
            <x-sos-input label="Confirm with your password to disable" name="password" type="password" required />
            <x-sos-button type="submit" variant="secondary" icon="shield-off">Disable two-factor authentication</x-sos-button>
        </form>
    @else
        <form action="{{ route('security.mfa.setup') }}" method="POST">
            @csrf
            <x-sos-button type="submit" variant="primary" icon="shield-check">Set up two-factor authentication</x-sos-button>
        </form>
    @endif
</x-sos-card>
</div></div>
@endsection
