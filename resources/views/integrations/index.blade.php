@extends('layouts.app')
@section('title', 'Integrations')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Integrations']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Integrations</h1><p class="sos-page-subtitle">Every third-party integration in one place — settings, honest connection status and the error log. Credentials live in the server environment only and are never stored in the database or the repo.</p></div>
<div><a href="{{ route('integrations.errors') }}" class="btn btn-outline-secondary">Error log</a></div></div>
<div class="row g-3">
@foreach($registry as $key => $integration)
@php $st = $statuses[$key]; $badge = $st['state'] === 'connected' ? 'success' : ($st['state'] === 'error' ? 'danger' : 'neutral'); $label = $st['state'] === 'connected' ? 'Connected' : ($st['state'] === 'error' ? 'Error' : 'Not connected'); @endphp
<div class="col-12 col-md-6 col-xl-4">
<x-sos-card title="{{ $integration['name'] }}" subtitle="{{ $integration['description'] }}">
    <p><x-sos-badge variant="{{ $badge }}">{{ $label }}</x-sos-badge></p>
    <p class="small text-muted mb-1">{{ $st['detail'] }}</p>
    <p class="small text-muted mb-3">Credentials: {{ $st['credential_source'] }}</p>
    @if($integrationErrors[$key]->isNotEmpty())
        <p class="fw-semibold small mb-1">Recent errors</p>
        <ul class="small text-muted mb-3">@foreach($integrationErrors[$key] as $e)<li>{{ $e['at']?->format('d M Y H:i') }} — {{ $e['message'] }}</li>@endforeach</ul>
    @endif
    <div class="d-flex gap-2">
        <a href="{{ route('integrations.show', $key) }}" class="btn btn-sm btn-outline-primary">Details &amp; errors</a>
        @if($integration['route'])<a href="{{ route($integration['route']) }}" class="btn btn-sm btn-outline-secondary">Settings</a>@endif
    </div>
</x-sos-card>
</div>
@endforeach
</div>
@endsection
