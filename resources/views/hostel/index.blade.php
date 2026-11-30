@extends('layouts.app')
@section('title', 'Hostels')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Hostel', 'url' => route('hostel.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Hostels</h1><p class="sos-page-subtitle">Buildings, rooms, beds, allocations, attendance, visitors and maintenance.</p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="New hostel">
@can('hostel.create')<form method="POST" action="{{ route('hostel.store') }}" class="row g-2">@csrf
<div class="col-md-3"><input name="name" class="sos-input" placeholder="Hostel name" required></div>
<div class="col-md-2"><select name="type" class="sos-input"><option value="boys">Boys</option><option value="girls">Girls</option></select></div>
<div class="col-md-3"><select name="warden_employee_id" class="sos-input"><option value="">Warden</option>@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->fullName() }}</option>@endforeach</select></div>
<div class="col-md-2"><input name="capacity" type="number" min="0" class="sos-input" placeholder="Capacity" required></div>
<div class="col-md-2"><x-sos-button type="submit" variant="primary">Add hostel</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Hostels">
@if($hostels->isEmpty())<x-sos-empty-state icon="bed-double" title="No hostels yet" description="Configure buildings, floors, rooms and beds, then allocate students." />@else
<x-sos-table :headers="['Hostel', 'Type', 'Warden', 'Rooms', 'Beds occupied', 'Capacity', '']">
@foreach($hostels as $h)<tr><td>{{ $h->name }}</td><td>{{ ucfirst($h->type) }}</td><td>{{ $h->warden?->fullName() ?? '—' }}</td><td>{{ $h->rooms->count() }}</td><td>{{ $h->rooms->flatMap->beds->where('status', 'occupied')->count() }}</td><td>{{ $h->capacity }}</td>
<td class="text-end"><a href="{{ route('hostel.show', $h) }}" class="sos-btn sos-btn-secondary sos-btn-sm">Open</a> <a href="{{ route('hostel.allocate.form', $h) }}" class="sos-btn sos-btn-secondary sos-btn-sm">Allocate</a></td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$hostels" /></div>@endif</x-sos-card>
@endsection
