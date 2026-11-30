@extends('layouts.app')
@section('title', 'Hostel Maintenance')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Hostel', 'url' => route('hostel.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Hostel Maintenance</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Raise a maintenance request">
@can('hostel.create')<form method="POST" action="{{ route('hostel.maintenance.store') }}" class="row g-2">@csrf
<div class="col-md-3"><select name="hostel_id" class="sos-input" required><option value="">Hostel</option>@foreach($hostels as $h)<option value="{{ $h->id }}">{{ $h->name }}</option>@endforeach</select></div>
<div class="col-md-3"><select name="hostel_room_id" class="sos-input"><option value="">Room (optional)</option>@foreach($rooms as $r)<option value="{{ $r->id }}">{{ $r->room_no }}</option>@endforeach</select></div>
<div class="col-md-3"><input name="title" class="sos-input" placeholder="Title" required></div>
<div class="col-md-2"><select name="priority" class="sos-input"><option value="low">Low</option><option value="normal" selected>Normal</option><option value="high">High</option></select></div>
<div class="col-md-1"><x-sos-button type="submit" variant="primary">Raise</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Requests">
@if($requests->isEmpty())<x-sos-empty-state icon="wrench" title="No maintenance requests" description="Maintenance requests for rooms and buildings appear here." />@else
<x-sos-table :headers="['Hostel', 'Room', 'Title', 'Priority', 'Status', '']">
@foreach($requests as $r)<tr><td>{{ $r->hostel?->name ?? '—' }}</td><td>{{ $r->room?->room_no ?? '—' }}</td><td>{{ $r->title }}</td><td>{{ ucfirst($r->priority) }}</td><td>{{ ucfirst(str_replace('_', ' ', $r->status)) }}</td>
<td class="text-end">@can('hostel.edit')@if($r->status !== 'resolved')<form method="POST" action="{{ route('hostel.maintenance.status', $r) }}" class="d-inline">@csrf<input type="hidden" name="status" value="{{ $r->status === 'open' ? 'in_progress' : 'resolved' }}"><button class="sos-btn sos-btn-secondary sos-btn-sm" type="submit">{{ $r->status === 'open' ? 'Start work' : 'Resolve' }}</button></form>@endif @endcan</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$requests" /></div>@endif</x-sos-card>
@endsection
