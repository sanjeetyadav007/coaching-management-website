@extends('layouts.app')
@section('title', 'Syllabus Chapter')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Syllabus Chapter']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Syllabus Chapter</h1><p class="sos-page-subtitle">Add or edit a syllabus chapter.</p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Chapter">
<form method="POST" action="{{ $chapter->exists ? route('academics.chapters.update', $chapter) : route('academics.chapters.store') }}">@csrf @if($chapter->exists) @method('PUT') @endif
<div class="row g-3">
<div class="col-md-6"><label class="form-label">Subject *</label><select name="subject_id" class="sos-input" required><option value="">Select subject</option>@foreach($subjects as $s)<option value="{{ $s->id }}" {{ old('subject_id', $chapter->subject_id) == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach</select></div>
<div class="col-md-6"><label class="form-label">Class</label><select name="class_id" class="sos-input"><option value="">All classes</option>@foreach($classes as $c)<option value="{{ $c->id }}" {{ old('class_id', $chapter->class_id) == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach</select></div>
<div class="col-md-8"><label class="form-label">Chapter title *</label><input name="title" value="{{ old('title', $chapter->title) }}" class="sos-input" required maxlength="255"></div>
<div class="col-md-2"><label class="form-label">Order</label><input type="number" name="sort_order" value="{{ old('sort_order', $chapter->sort_order ?? 0) }}" class="sos-input" min="0"></div>
<div class="col-md-2"><label class="form-label">Status *</label><select name="status" class="sos-input"><option value="planned" {{ $chapter->status === 'planned' ? 'selected' : '' }}>Planned</option><option value="in_progress" {{ $chapter->status === 'in_progress' ? 'selected' : '' }}>In progress</option><option value="completed" {{ $chapter->status === 'completed' ? 'selected' : '' }}>Completed</option></select></div>
<div class="col-12"><label class="form-label">Description</label><textarea name="description" class="sos-input" rows="3">{{ old('description', $chapter->description) }}</textarea></div></div>
<div class="mt-3"><x-sos-button type="submit" variant="primary">Save chapter</x-sos-button> <a href="{{ route('academics.syllabus') }}" class="sos-btn sos-btn-secondary">Cancel</a></div></form></x-sos-card>
@endsection
