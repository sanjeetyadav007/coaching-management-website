@extends('layouts.app')
@section('title', 'Substitute Teachers')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Substitute Teachers']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Substitute Teachers</h1><p class="sos-page-subtitle">Cover for absent teachers, conflict-checked against the substitute's own timetable.</p></div><a href="{{ route('timetable.index') }}" class="sos-btn sos-btn-secondary">Back to timetable</a></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Substitute assignments">
@if($subs->isEmpty())<x-sos-empty-state icon="user-check" title="No substitute assignments yet" description="Assign a substitute below." />@else
<x-sos-table :headers="['Date', 'Lesson', 'Absent teacher', 'Substitute', 'Status', '']">
@foreach($subs as $s)<tr><td>{{ $s->date->format('d M Y') }}</td><td>{{ $s->entry?->section?->schoolClass?->name }} {{ $s->entry?->section?->name }} · {{ $s->entry?->subject?->name }}</td><td>{{ $s->absentTeacher?->first_name }} {{ $s->absentTeacher?->last_name }}</td><td>{{ $s->substituteTeacher?->first_name }} {{ $s->substituteTeacher?->last_name }}</td><td>{{ ucfirst($s->status) }}</td>
<td class="text-end">@can('timetable.edit')<form method="POST" action="{{ route('timetable.substitutes.status', $s) }}" class="d-inline">@csrf<select name="status" class="sos-input" onchange="this.form.submit()"><option value="assigned" {{ $s->status === 'assigned' ? 'selected' : '' }}>Assigned</option><option value="completed" {{ $s->status === 'completed' ? 'selected' : '' }}>Completed</option><option value="cancelled" {{ $s->status === 'cancelled' ? 'selected' : '' }}>Cancelled</option></select></form>@endcan</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$subs" /></div>@endif</x-sos-card>
@can('timetable.create')
<x-sos-card title="Assign a substitute" class="mt-3">
<form method="POST" action="{{ route('timetable.substitutes.store') }}">@csrf
<div class="row g-3"><div class="col-md-5"><label class="form-label">Published lesson *</label><select name="timetable_entry_id" class="sos-input" required><option value="">Select lesson</option>@foreach($entries as $e)<option value="{{ $e->id }}">{{ ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'][$e->day_of_week - 1] ?? '' }} · {{ $e->section?->schoolClass?->name }} {{ $e->section?->name }} · {{ $e->subject?->name }} ({{ $e->teacher?->first_name }} {{ $e->teacher?->last_name }})</option>@endforeach</select></div>
<div class="col-md-3"><label class="form-label">Substitute teacher *</label><select name="substitute_teacher_id" class="sos-input" required><option value="">Select teacher</option>@foreach($teachers as $t)<option value="{{ $t->id }}">{{ $t->first_name }} {{ $t->last_name }}</option>@endforeach</select></div>
<div class="col-md-2"><label class="form-label">Date *</label><input type="date" name="date" value="{{ now()->toDateString() }}" class="sos-input" required></div>
<div class="col-md-2"><label class="form-label">Reason</label><input name="reason" class="sos-input" maxlength="500"></div></div>
<div class="mt-3"><x-sos-button type="submit" variant="primary">Assign substitute</x-sos-button></div></form></x-sos-card>
@endcan
@endsection
