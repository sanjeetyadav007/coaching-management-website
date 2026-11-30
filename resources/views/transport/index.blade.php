@extends('layouts.app')
@section('title', 'Transport Routes')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Transport', 'url' => route('transport.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Transport Routes</h1><p class="sos-page-subtitle">Routes, stops, vehicles, drivers and student allocations.</p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="New route">
@can('transport.create')<form method="POST" action="{{ route('transport.routes.store') }}" class="row g-2">@csrf
<div class="col-md-3"><input name="name" class="sos-input" placeholder="Route name" required></div>
<div class="col-md-2"><input name="code" class="sos-input" placeholder="Code" required></div>
<div class="col-md-2"><select name="vehicle_id" class="sos-input"><option value="">Vehicle</option>@foreach($vehicles as $v)<option value="{{ $v->id }}">{{ $v->registration_no }} ({{ $v->capacity }} seats)</option>@endforeach</select></div>
<div class="col-md-2"><select name="driver_id" class="sos-input"><option value="">Driver</option>@foreach($drivers as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>
<div class="col-md-2"><input name="fee_paise" type="number" min="0" class="sos-input" placeholder="Fee (paise/month)"></div>
<div class="col-md-1"><x-sos-button type="submit" variant="primary">Add</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Allocate a student">
@can('transport.create')<form method="POST" action="{{ route('transport.allocate') }}" class="row g-2">@csrf
<div class="col-md-4"><select name="student_id" class="sos-input" required><option value="">Student</option>@foreach($students as $s)<option value="{{ $s->id }}">{{ $s->fullName() }} ({{ $s->admission_no }})</option>@endforeach</select></div>
<div class="col-md-4"><select name="transport_route_id" class="sos-input" required><option value="">Route</option>@foreach($routes as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select></div>
<div class="col-md-4"><x-sos-button type="submit" variant="secondary">Allocate (capacity-checked)</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Routes">
@if($routes->isEmpty())<x-sos-empty-state icon="bus" title="No routes yet" description="Create routes, assign vehicles and drivers, then allocate students." />@else
<x-sos-table :headers="['Route', 'Code', 'Vehicle', 'Driver', 'Fee', 'Students', '']">
@foreach($routes as $r)<tr><td>{{ $r->name }}</td><td>{{ $r->code }}</td><td>{{ $r->vehicle?->registration_no ?? '—' }}</td><td>{{ $r->driver?->name ?? '—' }}</td><td>{{ \App\Support\Money::format((int)$r->fee_paise) }}</td><td>{{ $r->allocations()->where('status', 'active')->count() }}</td>
<td class="text-end"><a href="{{ route('transport.routes.show', $r) }}" class="sos-btn sos-btn-secondary sos-btn-sm">Open</a></td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$routes" /></div>@endif</x-sos-card>
@endsection
