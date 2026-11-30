@extends('layouts.app')
@section('title', 'Transport Attendance')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Transport', 'url' => route('transport.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Transport Attendance</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Mark attendance — {{ $date }}">
@can('transport.create')<form method="POST" action="{{ route('transport.attendance.store') }}" class="row g-2">@csrf
<div class="col-md-3"><select name="student_id" class="sos-input" required><option value="">Student</option>@foreach($students as $s)<option value="{{ $s->id }}">{{ $s->fullName() }}</option>@endforeach</select></div>
<div class="col-md-3"><select name="transport_route_id" class="sos-input" required><option value="">Route</option>@foreach($routes as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select></div>
<div class="col-md-2"><input name="date" type="date" class="sos-input" value="{{ $date }}" required></div>
<div class="col-md-2"><select name="status" class="sos-input"><option value="present">Present</option><option value="absent">Absent</option></select></div>
<div class="col-md-2"><x-sos-button type="submit" variant="primary">Mark</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Records">
@if($records->isEmpty())<x-sos-empty-state icon="bus" title="No records for this date" description="Mark transport attendance above." />@else
<x-sos-table :headers="['Student', 'Route', 'Date', 'Status']">
@foreach($records as $r)<tr><td>{{ $r->student?->fullName() ?? '—' }}</td><td>{{ $r->route?->name ?? '—' }}</td><td>{{ $r->date->format('d M Y') }}</td><td>{{ ucfirst($r->status) }}</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$records" /></div>@endif</x-sos-card>
@endsection
