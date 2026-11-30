@extends('layouts.app')
@section('title', 'Route — ' . ($route->name))
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Transport', 'url' => route('transport.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Route — {{ $route->name }}</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Route details"><p><strong>Vehicle:</strong> {{ $route->vehicle?->registration_no ?? '—' }} (capacity {{ $route->vehicle?->capacity ?? '—' }}) &nbsp; <strong>Driver:</strong> {{ $route->driver?->name ?? '—' }} &nbsp; <strong>Fee:</strong> {{ \App\Support\Money::format((int)$route->fee_paise) }} &nbsp; <strong>From:</strong> {{ $route->start_point ?? '—' }} <strong>To:</strong> {{ $route->end_point ?? '—' }}</p></x-sos-card>
<x-sos-card title="Stops">
@can('transport.create')<form method="POST" action="{{ route('transport.stops.store', $route) }}" class="row g-2">@csrf
<div class="col-md-4"><input name="name" class="sos-input" placeholder="Stop name" required></div>
<div class="col-md-2"><input name="sort_order" type="number" min="0" class="sos-input" placeholder="Order"></div>
<div class="col-md-2"><input name="distance_km" type="number" step="0.1" min="0" class="sos-input" placeholder="Distance (km)"></div>
<div class="col-md-2"><input name="pickup_time" type="time" class="sos-input"></div>
<div class="col-md-2"><x-sos-button type="submit" variant="secondary">Add stop</x-sos-button></div></form>@endcan
@if($route->stops->isEmpty())<p class="text-muted">No stops yet.</p>@else
<x-sos-table :headers="['Order', 'Stop', 'Distance (km)', 'Pickup time']">
@foreach($route->stops as $s)<tr><td>{{ $s->sort_order }}</td><td>{{ $s->name }}</td><td>{{ $s->distance_km ?? '—' }}</td><td>{{ $s->pickup_time ?? '—' }}</td></tr>@endforeach
</x-sos-table>@endif</x-sos-card>
<x-sos-card title="Allocated students">
@if($route->allocations->isEmpty())<p class="text-muted">No students allocated to this route.</p>@else
<x-sos-table :headers="['Student', 'Stop', 'Status', '']">
@foreach($route->allocations as $a)<tr><td>{{ $a->student?->fullName() ?? '—' }}</td><td>{{ $a->stop?->name ?? '—' }}</td><td>{{ ucfirst($a->status) }}</td>
<td class="text-end">@can('transport.edit')@if($a->status === 'active')<form method="POST" action="{{ route('transport.allocations.deallocate', $a) }}">@csrf<button class="sos-btn sos-btn-secondary sos-btn-sm" type="submit">Remove</button></form>@endif @endcan</td></tr>@endforeach
</x-sos-table>@endif</x-sos-card>
@endsection
