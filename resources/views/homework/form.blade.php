@extends('layouts.app')
@section('title', 'Homework')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Homework']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Homework</h1><p class="sos-page-subtitle">Assign or edit homework for a class.</p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Homework">
<form method="POST" action="{{ $homework->exists ? route('homework.update', $homework) : route('homework.store') }}" enctype="multipart/form-data">@csrf @if($homework->exists) @method('PUT') @endif
<div class="row g-3">
<div class="col-md-4"><label class="form-label">Subject *</label><select name="subject_id" class="sos-input" required><option value="">Select subject</option>@foreach($subjects as $s)<option value="{{ $s->id }}" {{ old('subject_id', $homework->subject_id) == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">Class *</label><select name="class_id" class="sos-input" required><option value="">Select class</option>@foreach($classes as $c)<option value="{{ $c->id }}" {{ old('class_id', $homework->class_id) == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">Section</label><select name="section_id" class="sos-input"><option value="">All sections</option>@foreach($sections as $sec)<option value="{{ $sec->id }}" {{ old('section_id', $homework->section_id) == $sec->id ? 'selected' : '' }}>{{ $sec->schoolClass?->name }} {{ $sec->name }}</option>@endforeach</select></div>
<div class="col-12"><label class="form-label">Title *</label><input name="title" value="{{ old('title', $homework->title) }}" class="sos-input" required maxlength="255"></div>
<div class="col-12"><label class="form-label">Description</label><textarea name="description" class="sos-input" rows="4">{{ old('description', $homework->description) }}</textarea></div>
<div class="col-md-3"><label class="form-label">Assigned *</label><input type="date" name="assigned_date" value="{{ old('assigned_date', $homework->assigned_date?->format('Y-m-d')) }}" class="sos-input" required></div>
<div class="col-md-3"><label class="form-label">Due *</label><input type="date" name="due_date" value="{{ old('due_date', $homework->due_date?->format('Y-m-d')) }}" class="sos-input" required></div>
<div class="col-md-3"><label class="form-label">Max marks</label><input type="number" name="max_marks" value="{{ old('max_marks', $homework->max_marks) }}" min="1" max="1000" class="sos-input"></div>
<div class="col-md-3"><label class="form-label">Status *</label><select name="status" class="sos-input"><option value="active" {{ $homework->status === 'active' ? 'selected' : '' }}>Active</option><option value="closed" {{ $homework->status === 'closed' ? 'selected' : '' }}>Closed</option></select></div>
<div class="col-md-6"><label class="form-label">Attachment</label><input type="file" name="attachment" class="sos-input">@if($homework->attachment_path)<small class="text-muted">Current file stored.</small>@endif</div></div>
<div class="mt-3"><x-sos-button type="submit" variant="primary">Save homework</x-sos-button> <a href="{{ route('homework.index') }}" class="sos-btn sos-btn-secondary">Cancel</a></div></form></x-sos-card>
@endsection
