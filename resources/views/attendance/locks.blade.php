@extends('layouts.app')
@section('title', 'Attendance Locks')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Attendance Locks']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Attendance Locks</h1><p class="sos-page-subtitle">Lock attendance for a date range so it can only change via an approved correction.</p></div><a href="{{ route('attendance.index') }}" class="sos-btn sos-btn-secondary">Mark attendance</a></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Active locks">
@if($locks->isEmpty())<x-sos-empty-state icon="lock" title="No attendance locks" description="Lock a date range below." />@else
<x-sos-table :headers="['From', 'To', 'Class', 'Section', 'Reason', '']">
@foreach($locks as $l)<tr><td>{{ $l->date_from->format('d M Y') }}</td><td>{{ $l->date_to->format('d M Y') }}</td><td>{{ $l->class_id ?? 'All' }}</td><td>{{ $l->section_id ?? 'All' }}</td><td>{{ $l->reason ?? '—' }}</td>
<td class="text-end">@can('attendance.manage')<form method="POST" action="{{ route('attendance.locks.destroy', $l) }}" class="d-inline" onsubmit="return confirm('Remove this lock?')">@csrf @method('DELETE')<button class="sos-btn sos-btn-danger sos-btn-sm">Remove</button></form>@endcan</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$locks" /></div>@endif</x-sos-card>
@can('attendance.manage')
<x-sos-card title="Lock attendance" class="mt-3">
<form method="POST" action="{{ route('attendance.locks.store') }}">@csrf
<div class="row g-3"><div class="col-md-3"><label class="form-label">From *</label><input type="date" name="date_from" class="sos-input" required></div>
<div class="col-md-3"><label class="form-label">To *</label><input type="date" name="date_to" class="sos-input" required></div>
<div class="col-md-3"><label class="form-label">Class (optional)</label><select name="class_id" class="sos-input"><option value="">All classes</option>@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
<div class="col-md-3"><label class="form-label">Reason</label><input name="reason" class="sos-input" maxlength="500"></div></div>
<div class="mt-3"><x-sos-button type="submit" variant="primary">Lock attendance</x-sos-button></div></form></x-sos-card>
@endcan
@endsection
