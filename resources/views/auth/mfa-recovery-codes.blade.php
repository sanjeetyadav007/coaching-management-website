@extends('layouts.app')
@section('title', 'Recovery codes')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Two-factor authentication', 'url' => route('security.mfa')], ['label' => 'Recovery codes']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Recovery codes</h1><p class="sos-page-subtitle">Save these somewhere safe — each code signs you in once if you lose your authenticator app. They are shown only on this page and cannot be viewed again afterwards.</p></div></div>
<div class="row g-3"><div class="col-12 col-lg-6">
<x-sos-card title="Your recovery codes">
    <div class="alert alert-warning">Store these codes now. If you leave this page without saving them, generate a new set from the two-factor page.</div>
    <ul class="list-group list-group-flush">
        @foreach($codes as $code)
            <li class="list-group-item font-monospace fs-5">{{ $code }}</li>
        @endforeach
    </ul>
    <div class="mt-3">
        <a href="{{ route('security.mfa') }}" class="btn btn-primary">I have saved my codes</a>
    </div>
</x-sos-card>
</div></div>
@endsection
