@extends('layouts.app')
@section('title', 'Set up two-factor authentication')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Two-factor authentication', 'url' => route('security.mfa')], ['label' => 'Set up']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Set up two-factor authentication</h1><p class="sos-page-subtitle">Scan the QR code with your authenticator app, then enter the 6-digit code to confirm.</p></div></div>
<div class="row g-3"><div class="col-12 col-lg-6">
<x-sos-card title="Scan QR code">
    <div class="text-center mb-3"><img src="{{ $qrDataUri }}" alt="TOTP QR code" style="max-width:220px"></div>
    <p class="text-muted small">If you cannot scan, enter this secret manually: <code>{{ $secret }}</code></p>
    <form action="{{ route('security.mfa.confirm') }}" method="POST">
        @csrf
        <x-sos-input label="Verification code" name="code" type="text" required hint="6 digits from your authenticator app" />
        <x-sos-button type="submit" variant="primary" icon="shield-check">Verify &amp; enable</x-sos-button>
    </form>
</x-sos-card>
</div></div>
@endsection
