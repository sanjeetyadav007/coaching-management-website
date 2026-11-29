@extends('layouts.app')
@section('title', 'Lesson Plan')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Lesson Plan']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Lesson Plan</h1><p class="sos-page-subtitle">Plan a lesson for a class and date.</p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Lesson plan">
<form method="POST" action="{{ $plan->exists ? route('academics.lesson-plans.update', $plan) : route('academics.lesson-plans.store') }}">@csrf @if($plan->exists) @method('PUT') @endif
<div class="row g-3">
<div class="col-md-4"><label class="form-label">Subject *</label><select name="subject_id" class="sos-input" required><option value="">Select subject</option>@foreach($subjects as $s)<option value="{{ $s->id }}" {{ old('subject_id', $plan->subject_id) == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">Class *</label><select name="class_id" class="sos-input" required><option value="">Select class</option>@foreach($classes as $c)<option value="{{ $c->id }}" {{ old('class_id', $plan->class_id) == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">Section</label><select name="section_id" class="sos-input"><option value="">All sections</option>@foreach($sections as $sec)<option value="{{ $sec->id }}" {{ old('section_id', $plan->section_id) == $sec->id ? 'selected' : '' }}>{{ $sec->schoolClass?->name }} {{ $sec->name }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">Chapter</label><select name="syllabus_chapter_id" class="sos-input"><option value="">None</option>@foreach($chapters as $ch)<option value="{{ $ch->id }}" {{ old('syllabus_chapter_id', $plan->syllabus_chapter_id) == $ch->id ? 'selected' : '' }}>{{ $ch->title }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">Date *</label><input type="date" name="plan_date" value="{{ old('plan_date', $plan->plan_date?->format('Y-m-d')) }}" class="sos-input" required></div>
<div class="col-md-4"><label class="form-label">Status *</label><select name="status" class="sos-input"><option value="draft" {{ $plan->status === 'draft' ? 'selected' : '' }}>Draft</option><option value="approved" {{ $plan->status === 'approved' ? 'selected' : '' }}>Approved</option><option value="delivered" {{ $plan->status === 'delivered' ? 'selected' : '' }}>Delivered</option></select></div>
<div class="col-12"><label class="form-label">Topic *</label><input name="topic" value="{{ old('topic', $plan->topic) }}" class="sos-input" required maxlength="255"></div>
<div class="col-md-4"><label class="form-label">Objectives</label><textarea name="objectives" class="sos-input" rows="3">{{ old('objectives', $plan->objectives) }}</textarea></div>
<div class="col-md-4"><label class="form-label">Activities</label><textarea name="activities" class="sos-input" rows="3">{{ old('activities', $plan->activities) }}</textarea></div>
<div class="col-md-4"><label class="form-label">Materials</label><textarea name="materials" class="sos-input" rows="3">{{ old('materials', $plan->materials) }}</textarea></div></div>
<div class="mt-3"><x-sos-button type="submit" variant="primary">Save lesson plan</x-sos-button> <a href="{{ route('academics.lesson-plans') }}" class="sos-btn sos-btn-secondary">Cancel</a></div></form></x-sos-card>
@endsection
