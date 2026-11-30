@extends('layouts.app')
@section('title', $integration['name'])
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Integrations', 'url' => route('integrations.index')], ['label' => $integration['name']]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">{{ $integration['name'] }}</h1><p class="sos-page-subtitle">{{ $integration['description'] }}</p></div></div>
<div class="row g-3"><div class="col-12 col-lg-6">
<x-sos-card title="Connection status">
    @php $badge = $status['state'] === 'connected' ? 'success' : ($status['state'] === 'error' ? 'danger' : 'neutral'); $label = $status['state'] === 'connected' ? 'Connected' : ($status['state'] === 'error' ? 'Error' : 'Not connected'); @endphp
    <p><x-sos-badge variant="{{ $badge }}">{{ $label }}</x-sos-badge></p>
    <p class="small text-muted">{{ $status['detail'] }}</p>
    <p class="small text-muted mb-0">Credentials: {{ $status['credential_source'] }}</p>
    @if($integration['route'])
        <div class="mt-3"><a href="{{ route($integration['route']) }}" class="btn btn-primary">Open settings</a></div>
    @endif
</x-sos-card>
</div><div class="col-12 col-lg-6">
<x-sos-card title="Recent errors" subtitle="Failed calls and deliveries for this integration.">
    @if($integrationErrors->isEmpty())
        <p class="text-muted mb-0">No errors recorded.</p>
    @else
        <ul class="small mb-0">@foreach($integrationErrors as $e)<li>{{ $e['at']?->format('d M Y H:i') }} — [{{ $e['source'] }}] {{ $e['message'] }}</li>@endforeach</ul>
    @endif
</x-sos-card>
</div></div>
@endsection
