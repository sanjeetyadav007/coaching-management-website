@extends('layouts.app')
@section('title', 'Hostel — ' . ($hostel->name))
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Hostel', 'url' => route('hostel.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Hostel — {{ $hostel->name }}</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Hostel details"><p><strong>Type:</strong> {{ ucfirst($hostel->type) }} &nbsp; <strong>Warden:</strong> {{ $hostel->warden?->fullName() ?? '—' }} &nbsp; <strong>Capacity:</strong> {{ $hostel->capacity }} &nbsp; <strong>Address:</strong> {{ $hostel->address ?? '—' }}</p></x-sos-card>
<x-sos-card title="Add a room">
@can('hostel.create')<form method="POST" action="{{ route('hostel.rooms.store', $hostel) }}" class="row g-2">@csrf
<div class="col-md-3"><input name="floor" type="number" min="0" class="sos-input" placeholder="Floor" required></div>
<div class="col-md-3"><input name="room_no" class="sos-input" placeholder="Room no." required></div>
<div class="col-md-3"><input name="capacity" type="number" min="1" class="sos-input" placeholder="Beds in room" required></div>
<div class="col-md-3"><x-sos-button type="submit" variant="primary">Add room (creates beds)</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Rooms & beds">
@if($hostel->rooms->isEmpty())<x-sos-empty-state icon="bed-double" title="No rooms yet" description="Add rooms; beds are created automatically from the room capacity." />@else
<x-sos-table :headers="['Floor', 'Room', 'Capacity', 'Occupied', 'Beds']">
@foreach($hostel->rooms as $room)<tr><td>{{ $room->floor }}</td><td>{{ $room->room_no }}</td><td>{{ $room->capacity }}</td><td>{{ $room->beds->where('status', 'occupied')->count() }}</td><td>@foreach($room->beds as $bed)<span class="badge {{ $bed->status === 'occupied' ? 'bg-primary' : 'bg-secondary' }}">{{ $bed->bed_no }}{{ $bed->student ? ': '.$bed->student->fullName() : '' }}</span> @endforeach</td></tr>@endforeach
</x-sos-table>@endif</x-sos-card>
<x-sos-card title="Active allocations">
@if($allocations->isEmpty())<p class="text-muted">No active allocations.</p>@else
<x-sos-table :headers="['Student', 'Room', 'Bed', 'Allocated', '']">
@foreach($allocations as $a)<tr><td>{{ $a->student?->fullName() ?? '—' }}</td><td>{{ $a->room?->room_no ?? '—' }}</td><td>{{ $a->bed?->bed_no ?? '—' }}</td><td>{{ $a->allocated_date->format('d M Y') }}</td>
<td class="text-end">@can('hostel.edit')<form method="POST" action="{{ route('hostel.allocations.vacate', $a) }}">@csrf<button class="sos-btn sos-btn-secondary sos-btn-sm" type="submit">Vacate</button></form>@endcan</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$allocations" /></div>@endif</x-sos-card>
@endsection
