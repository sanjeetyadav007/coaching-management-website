@extends('layouts.app')
@section('title', 'Classrooms')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Classrooms']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Classrooms</h1><p class="sos-page-subtitle">Rooms available for timetable allocation.</p></div><a href="{{ route('timetable.index') }}" class="sos-btn sos-btn-secondary">Back to timetable</a></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Classrooms">
@if($rooms->isEmpty())<x-sos-empty-state icon="door-open" title="No classrooms yet" description="Add rooms below." />@else
<x-sos-table :headers="['Name', 'Room no.', 'Building', 'Capacity', 'Status', '']">
@foreach($rooms as $r)<tr><td>{{ $r->name }}</td><td>{{ $r->room_no ?? '—' }}</td><td>{{ $r->building ?? '—' }}</td><td>{{ $r->capacity ?? '—' }}</td><td>{{ ucfirst($r->status) }}</td>
<td class="text-end">@can('timetable.delete')<form method="POST" action="{{ route('timetable.classrooms.destroy', $r) }}" class="d-inline" onsubmit="return confirm('Delete this classroom?')">@csrf @method('DELETE')<button class="sos-btn sos-btn-danger sos-btn-sm">Delete</button></form>@endcan</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$rooms" /></div>@endif</x-sos-card>
@can('timetable.create')
<x-sos-card title="Add classroom" class="mt-3">
<form method="POST" action="{{ route('timetable.classrooms.store') }}">@csrf
<div class="row g-3"><div class="col-md-3"><label class="form-label">Name *</label><input name="name" class="sos-input" required maxlength="255" placeholder="Room A-101"></div>
<div class="col-md-2"><label class="form-label">Room no.</label><input name="room_no" class="sos-input" maxlength="50"></div>
<div class="col-md-3"><label class="form-label">Building</label><input name="building" class="sos-input" maxlength="100"></div>
<div class="col-md-2"><label class="form-label">Capacity</label><input type="number" name="capacity" min="1" class="sos-input"></div>
<div class="col-md-2"><label class="form-label">Status *</label><select name="status" class="sos-input"><option value="active">Active</option><option value="inactive">Inactive</option></select></div></div>
<div class="mt-3"><x-sos-button type="submit" variant="primary">Add classroom</x-sos-button></div></form></x-sos-card>
@endcan
@endsection
