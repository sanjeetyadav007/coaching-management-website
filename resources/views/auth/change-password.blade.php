@extends('layouts.app')
@section('title', 'Change password')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Change password']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Change password</h1><p class="sos-page-subtitle">Your current password is required. New passwords need 8+ characters, mixed case and a number.</p></div></div>
<div class="row g-3"><div class="col-12 col-lg-6">
<x-sos-card title="Change password">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    <form action="{{ route('security.password.update') }}" method="POST">
        @csrf @method('PUT')
        <x-sos-input label="Current password" name="current_password" type="password" required />
        <x-sos-input label="New password" name="password" type="password" required />
        <x-sos-input label="Confirm new password" name="password_confirmation" type="password" required />
        <x-sos-button type="submit" variant="primary" icon="key-round">Change password</x-sos-button>
    </form>
</x-sos-card>
</div></div>
@endsection
