@extends('layouts.app')
@section('title', 'Timetable Entry')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Timetable Entry']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Timetable Entry</h1><p class="sos-page-subtitle">Allocate a teacher, subject and room to a period. Double-booking is blocked.</p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Timetable entry">
<form method="POST" action="{{ $entry->exists ? route('timetable.entries.update', $entry) : route('timetable.entries.store') }}">@csrf @if($entry->exists) @method('PUT') @endif
<div class="row g-3">
<div class="col-md-4"><label class="form-label">Section *</label><select name="section_id" class="sos-input" required><option value="">Select section</option>@foreach($sections as $sec)<option value="{{ $sec->id }}" {{ old('section_id', $entry->section_id) == $sec->id ? 'selected' : '' }}>{{ $sec->schoolClass?->name }} {{ $sec->name }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">Day *</label><select name="day_of_week" class="sos-input" required>@foreach([1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday'] as $d => $day)<option value="{{ $d }}" {{ old('day_of_week', $entry->day_of_week) == $d ? 'selected' : '' }}>{{ $day }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">Period *</label><select name="period_id" class="sos-input" required><option value="">Select period</option>@foreach($periods as $p)<option value="{{ $p->id }}" {{ old('period_id', $entry->period_id) == $p->id ? 'selected' : '' }}>{{ $p->name }} ({{ substr($p->start_time, 0, 5) }}–{{ substr($p->end_time, 0, 5) }})</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">Subject</label><select name="subject_id" class="sos-input"><option value="">None</option>@foreach($subjects as $s)<option value="{{ $s->id }}" {{ old('subject_id', $entry->subject_id) == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">Teacher</label><select name="teacher_id" class="sos-input"><option value="">None</option>@foreach($teachers as $t)<option value="{{ $t->id }}" {{ old('teacher_id', $entry->teacher_id) == $t->id ? 'selected' : '' }}>{{ $t->first_name }} {{ $t->last_name }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">Classroom</label><select name="classroom_id" class="sos-input"><option value="">None</option>@foreach($classrooms as $r)<option value="{{ $r->id }}" {{ old('classroom_id', $entry->classroom_id) == $r->id ? 'selected' : '' }}>{{ $r->name }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">Status *</label><select name="status" class="sos-input"><option value="draft" {{ $entry->status === 'draft' ? 'selected' : '' }}>Draft</option><option value="published" {{ $entry->status === 'published' ? 'selected' : '' }}>Published</option></select></div></div>
<p class="text-muted small mt-2">Saving checks for conflicts: the same teacher or classroom cannot be booked twice in the same period.</p>
<div class="mt-3"><x-sos-button type="submit" variant="primary">Save entry</x-sos-button> <a href="{{ route('timetable.index') }}" class="sos-btn sos-btn-secondary">Cancel</a></div></form></x-sos-card>
@endsection
