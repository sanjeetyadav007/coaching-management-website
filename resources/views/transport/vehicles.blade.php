@extends('layouts.app')
@section('title', 'Vehicles')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Transport', 'url' => route('transport.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Vehicles</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Add vehicle">
@can('transport.create')<form method="POST" action="{{ route('transport.vehicles.store') }}" class="row g-2">@csrf
<div class="col-md-3"><input name="registration_no" class="sos-input" placeholder="Registration no." required></div>
<div class="col-md-3"><input name="name" class="sos-input" placeholder="Vehicle name" required></div>
<div class="col-md-2"><select name="type" class="sos-input"><option value="bus">Bus</option><option value="van">Van</option><option value="car">Car</option></select></div>
<div class="col-md-2"><input name="capacity" type="number" min="1" class="sos-input" placeholder="Capacity" required></div>
<div class="col-md-2"><select name="fuel_type" class="sos-input"><option value="diesel">Diesel</option><option value="petrol">Petrol</option><option value="cng">CNG</option><option value="electric">Electric</option></select></div>
<div class="col-md-3"><input name="make_model" class="sos-input" placeholder="Make / model"></div>
<div class="col-md-3"><input name="gps_device_id" class="sos-input" placeholder="GPS device ID (optional)"></div>
<div class="col-md-2"><input name="insurance_expiry" type="date" class="sos-input"></div>
<div class="col-md-2"><input name="fitness_expiry" type="date" class="sos-input"></div>
<div class="col-md-2"><x-sos-button type="submit" variant="primary">Add vehicle</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Vehicles">
@if($vehicles->isEmpty())<x-sos-empty-state icon="bus" title="No vehicles" description="Register vehicles with capacity, insurance and fitness dates." />@else
<x-sos-table :headers="['Registration', 'Name', 'Type', 'Capacity', 'Status', 'Insurance expiry', 'GPS', '']">
@foreach($vehicles as $v)<tr><td>{{ $v->registration_no }}</td><td>{{ $v->name }}</td><td>{{ ucfirst($v->type) }}</td><td>{{ $v->capacity }}</td><td>{{ ucfirst($v->status) }}</td><td>{{ $v->insurance_expiry?->format('d M Y') ?? '—' }}</td><td>{{ $v->gps_status === 'connected' ? 'Connected' : 'Not connected' }}</td>
<td class="text-end"><a href="{{ route('transport.vehicles.show', $v) }}" class="sos-btn sos-btn-secondary sos-btn-sm">Open</a></td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$vehicles" /></div>@endif</x-sos-card>
@endsection
