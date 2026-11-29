@extends('layouts.app')
@section('title', 'Class Diary')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Class Diary']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Class Diary</h1><p class="sos-page-subtitle">Record what was taught today.</p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Diary entry">
<form method="POST" action="{{ $diary->exists ? route('academics.diaries.update', $diary) : route('academics.diaries.store') }}">@csrf @if($diary->exists) @method('PUT') @endif
<div class="row g-3">
<div class="col-md-4"><label class="form-label">Section *</label><select name="section_id" class="sos-input" required><option value="">Select section</option>@foreach($sections as $sec)<option value="{{ $sec->id }}" {{ old('section_id', $diary->section_id) == $sec->id ? 'selected' : '' }}>{{ $sec->schoolClass?->name }} {{ $sec->name }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">Subject</label><select name="subject_id" class="sos-input"><option value="">None</option>@foreach($subjects as $s)<option value="{{ $s->id }}" {{ old('subject_id', $diary->subject_id) == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">Date *</label><input type="date" name="diary_date" value="{{ old('diary_date', $diary->diary_date?->format('Y-m-d')) }}" class="sos-input" required></div>
<div class="col-12"><label class="form-label">Topic *</label><input name="topic" value="{{ old('topic', $diary->topic) }}" class="sos-input" required maxlength="255"></div>
<div class="col-md-6"><label class="form-label">Summary</label><textarea name="summary" class="sos-input" rows="3">{{ old('summary', $diary->summary) }}</textarea></div>
<div class="col-md-6"><label class="form-label">Homework note</label><textarea name="homework_note" class="sos-input" rows="3">{{ old('homework_note', $diary->homework_note) }}</textarea></div></div>
<div class="mt-3"><x-sos-button type="submit" variant="primary">Save diary entry</x-sos-button> <a href="{{ route('academics.diaries') }}" class="sos-btn sos-btn-secondary">Cancel</a></div></form></x-sos-card>
@endsection
