@extends('layouts.app')
@section('title', 'Vehicle — ' . ($vehicle->registration_no))
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Transport', 'url' => route('transport.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Vehicle — {{ $vehicle->registration_no }}</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Vehicle details"><p><strong>Name:</strong> {{ $vehicle->name }} &nbsp; <strong>Type:</strong> {{ ucfirst($vehicle->type) }} &nbsp; <strong>Capacity:</strong> {{ $vehicle->capacity }} &nbsp; <strong>Fuel:</strong> {{ ucfirst($vehicle->fuel_type) }} &nbsp; <strong>Status:</strong> {{ ucfirst($vehicle->status) }} &nbsp; <strong>GPS:</strong> {{ $vehicle->gps_status === 'connected' ? 'Connected' : 'Not connected' }}</p></x-sos-card>
<x-sos-card title="Record maintenance">
@can('transport.create')<form method="POST" action="{{ route('transport.maintenance.store', $vehicle) }}" class="row g-2">@csrf
<div class="col-md-3"><input name="type" class="sos-input" placeholder="Type (e.g. Service)" required></div>
<div class="col-md-3"><input name="description" class="sos-input" placeholder="Description"></div>
<div class="col-md-2"><input name="cost_paise" type="number" min="0" class="sos-input" placeholder="Cost (paise)" required></div>
<div class="col-md-2"><input name="service_date" type="date" class="sos-input" required></div>
<div class="col-md-2"><x-sos-button type="submit" variant="secondary">Save</x-sos-button></div></form>@endcan
@if($vehicle->maintenance->isEmpty())<p class="text-muted">No maintenance records.</p>@else
<x-sos-table :headers="['Type', 'Service date', 'Cost', 'Vendor']">
@foreach($vehicle->maintenance as $m)<tr><td>{{ $m->type }}</td><td>{{ $m->service_date->format('d M Y') }}</td><td>{{ \App\Support\Money::format((int)$m->cost_paise) }}</td><td>{{ $m->vendor ?? '—' }}</td></tr>@endforeach
</x-sos-table>@endif</x-sos-card>
<x-sos-card title="Fuel records">
@can('transport.create')<form method="POST" action="{{ route('transport.fuel.store', $vehicle) }}" class="row g-2">@csrf
<div class="col-md-3"><input name="fuel_date" type="date" class="sos-input" required></div>
<div class="col-md-3"><input name="litres" type="number" step="0.01" min="0" class="sos-input" placeholder="Litres" required></div>
<div class="col-md-3"><input name="cost_paise" type="number" min="0" class="sos-input" placeholder="Cost (paise)" required></div>
<div class="col-md-3"><x-sos-button type="submit" variant="secondary">Save fuel</x-sos-button></div></form>@endcan
@if($vehicle->fuelRecords->isEmpty())<p class="text-muted">No fuel records.</p>@else
<x-sos-table :headers="['Date', 'Litres', 'Cost', 'Odometer (km)']">
@foreach($vehicle->fuelRecords as $f)<tr><td>{{ $f->fuel_date->format('d M Y') }}</td><td>{{ $f->litres }}</td><td>{{ \App\Support\Money::format((int)$f->cost_paise) }}</td><td>{{ $f->odometer_km ?? '—' }}</td></tr>@endforeach
</x-sos-table>@endif</x-sos-card>
<x-sos-card title="Insurance">
@can('transport.create')<form method="POST" action="{{ route('transport.insurance.store', $vehicle) }}" class="row g-2">@csrf
<div class="col-md-3"><input name="provider" class="sos-input" placeholder="Provider" required></div>
<div class="col-md-2"><input name="policy_no" class="sos-input" placeholder="Policy no." required></div>
<div class="col-md-2"><input name="start_date" type="date" class="sos-input" required></div>
<div class="col-md-2"><input name="end_date" type="date" class="sos-input" required></div>
<div class="col-md-2"><input name="premium_paise" type="number" min="0" class="sos-input" placeholder="Premium (paise)" required></div>
<div class="col-md-1"><x-sos-button type="submit" variant="secondary">Save</x-sos-button></div></form>@endcan
@if($vehicle->insuranceRecords->isEmpty())<p class="text-muted">No insurance records.</p>@else
<x-sos-table :headers="['Provider', 'Policy', 'Valid to', 'Premium']">
@foreach($vehicle->insuranceRecords as $i)<tr><td>{{ $i->provider }}</td><td>{{ $i->policy_no }}</td><td>{{ $i->end_date->format('d M Y') }}</td><td>{{ \App\Support\Money::format((int)$i->premium_paise) }}</td></tr>@endforeach
</x-sos-table>@endif</x-sos-card>
@endsection
