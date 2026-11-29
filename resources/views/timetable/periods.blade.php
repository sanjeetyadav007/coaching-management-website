@extends('layouts.app')
@section('title', 'Periods')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Periods']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Periods</h1><p class="sos-page-subtitle">School timings — periods, breaks, lunch and assembly.</p></div><a href="{{ route('timetable.index') }}" class="sos-btn sos-btn-secondary">Back to timetable</a></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Periods">
@if($periods->isEmpty())<x-sos-empty-state icon="clock" title="No periods configured" description="Add the school's daily periods below." />@else
<x-sos-table :headers="['Order', 'Name', 'Start', 'End', 'Type', '']">
@foreach($periods as $p)<tr><td>{{ $p->sort_order }}</td><td>{{ $p->name }}</td><td>{{ substr($p->start_time, 0, 5) }}</td><td>{{ substr($p->end_time, 0, 5) }}</td><td>{{ ucfirst($p->type) }}</td>
<td class="text-end">@can('timetable.delete')<form method="POST" action="{{ route('timetable.periods.destroy', $p) }}" class="d-inline" onsubmit="return confirm('Delete this period?')">@csrf @method('DELETE')<button class="sos-btn sos-btn-danger sos-btn-sm">Delete</button></form>@endcan</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$periods" /></div>@endif</x-sos-card>
@can('timetable.create')
<x-sos-card title="Add period" class="mt-3">
<form method="POST" action="{{ route('timetable.periods.store') }}">@csrf
<div class="row g-3"><div class="col-md-3"><label class="form-label">Name *</label><input name="name" class="sos-input" required maxlength="100" placeholder="Period 1"></div>
<div class="col-md-2"><label class="form-label">Start *</label><input type="time" name="start_time" class="sos-input" required></div>
<div class="col-md-2"><label class="form-label">End *</label><input type="time" name="end_time" class="sos-input" required></div>
<div class="col-md-3"><label class="form-label">Type *</label><select name="type" class="sos-input"><option value="lecture">Lecture</option><option value="break">Break</option><option value="lunch">Lunch</option><option value="assembly">Assembly</option></select></div>
<div class="col-md-2"><label class="form-label">Order</label><input type="number" name="sort_order" value="0" min="0" class="sos-input"></div></div>
<div class="mt-3"><x-sos-button type="submit" variant="primary">Add period</x-sos-button></div></form></x-sos-card>
@endcan
@endsection
