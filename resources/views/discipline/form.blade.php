@extends('layouts.app')
@section('title', 'Behaviour Record')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Behaviour Record']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Behaviour Record</h1><p class="sos-page-subtitle">Record behaviour, an incident or a disciplinary action.</p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Behaviour record">
<form method="POST" action="{{ route('discipline.store') }}">@csrf
<div class="row g-3">
<div class="col-md-6"><label class="form-label">Student *</label><select name="student_id" class="sos-input" required><option value="">Select student</option>@foreach($students as $st)<option value="{{ $st->id }}">{{ $st->fullName() }} ({{ $st->admission_no }})</option>@endforeach</select></div>
<div class="col-md-3"><label class="form-label">Type *</label><select name="type" class="sos-input"><option value="positive" {{ $record->type === 'positive' ? 'selected' : '' }}>Positive</option><option value="incident" {{ $record->type === 'incident' ? 'selected' : '' }}>Incident</option><option value="disciplinary" {{ $record->type === 'disciplinary' ? 'selected' : '' }}>Disciplinary</option><option value="counselling" {{ $record->type === 'counselling' ? 'selected' : '' }}>Counselling</option></select></div>
<div class="col-md-3"><label class="form-label">Date *</label><input type="date" name="incident_date" value="{{ old('incident_date', $record->incident_date?->format('Y-m-d')) }}" max="{{ now()->toDateString() }}" class="sos-input" required></div>
<div class="col-md-4"><label class="form-label">Category</label><input name="category" value="{{ old('category', $record->category) }}" class="sos-input" maxlength="100" placeholder="e.g. Bullying, Late, Honesty"></div>
<div class="col-md-4"><label class="form-label">Severity *</label><select name="severity" class="sos-input"><option value="low" {{ $record->severity === 'low' ? 'selected' : '' }}>Low</option><option value="medium" {{ $record->severity === 'medium' ? 'selected' : '' }}>Medium</option><option value="high" {{ $record->severity === 'high' ? 'selected' : '' }}>High</option></select></div>
<div class="col-md-4"><label class="form-label">Status *</label><select name="status" class="sos-input"><option value="open" {{ $record->status === 'open' ? 'selected' : '' }}>Open</option><option value="in_review" {{ $record->status === 'in_review' ? 'selected' : '' }}>In review</option><option value="resolved" {{ $record->status === 'resolved' ? 'selected' : '' }}>Resolved</option><option value="closed" {{ $record->status === 'closed' ? 'selected' : '' }}>Closed</option></select></div>
<div class="col-12"><label class="form-label">Description *</label><textarea name="description" class="sos-input" rows="4" required>{{ old('description', $record->description) }}</textarea></div>
<div class="col-12"><label class="form-label">Action taken</label><textarea name="action_taken" class="sos-input" rows="2">{{ old('action_taken', $record->action_taken) }}</textarea></div>
<div class="col-12"><div class="form-check"><input type="checkbox" name="is_restricted" value="1" class="form-check-input" id="res"><label class="form-check-label" for="res">Restricted note (visible only to senior staff)</label></div>
<label class="form-label mt-2">Restricted note</label><textarea name="restricted_note" class="sos-input" rows="2">{{ old('restricted_note', $record->restricted_note) }}</textarea></div></div>
<div class="mt-3"><x-sos-button type="submit" variant="primary">Save record</x-sos-button> <a href="{{ route('discipline.index') }}" class="sos-btn sos-btn-secondary">Cancel</a></div></form></x-sos-card>
@endsection
