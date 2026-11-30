@extends('layouts.app')
@section('title', 'Vehicle GPS Tracking')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Transport', 'url' => route('transport.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Vehicle GPS Tracking</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="GPS status: Not connected">
<p class="text-muted">No GPS provider is connected. This page is integration-ready: configure a provider below and the vehicle list will show live status once a provider is verified. No live location is shown until then.</p>
<p><strong>Configured provider:</strong> {{ $provider ?: 'None' }}</p>
@can('transport.edit')<form method="POST" action="{{ route('transport.gps.update') }}" class="row g-2">@csrf
<div class="col-md-4"><input name="gps_provider" class="sos-input" placeholder="Provider name (e.g. Traccar)" value="{{ $provider }}"></div>
<div class="col-md-4"><input name="gps_api_key" type="password" class="sos-input" placeholder="Provider API key"></div>
<div class="col-md-4"><x-sos-button type="submit" variant="primary">Save provider settings</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Vehicles">
@if($vehicles->isEmpty())<p class="text-muted">No vehicles registered.</p>@else
<x-sos-table :headers="['Registration', 'Name', 'GPS device', 'GPS status']">
@foreach($vehicles as $v)<tr><td>{{ $v->registration_no }}</td><td>{{ $v->name }}</td><td>{{ $v->gps_device_id ?? '—' }}</td><td>Not connected</td></tr>@endforeach
</x-sos-table>@endif</x-sos-card>
@endsection
