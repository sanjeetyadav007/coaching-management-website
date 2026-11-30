@extends('layouts.app')
@section('title', isset($exam->id) ? 'Edit Exam' : 'New Exam')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Examinations', 'url' => route('exams.index')], ['label' => isset($exam->id) ? 'Edit' : 'New']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">{{ isset($exam->id) ? 'Edit Exam' : 'New Exam' }}</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Exam details">
<form method="POST" action="{{ isset($exam->id) ? route('exams.update', $exam) : route('exams.store') }}">
@csrf @if(isset($exam->id))@method('PUT')@endif
<x-sos-input label="Exam name" name="name" :value="$exam->name" required />
<div class="row"><div class="col-md-6"><x-sos-select label="Category" name="exam_category_id" :options="$categories->pluck('name', 'id')" :value="$exam->exam_category_id" required /></div>
<div class="col-md-6"><x-sos-select label="Academic session" name="academic_session_id" :options="$sessions->pluck('name', 'id')" :value="$exam->academic_session_id" required /></div></div>
<div class="row"><div class="col-md-6"><x-sos-select label="Class" name="class_id" :options="$classes->pluck('name', 'id')" :value="$exam->class_id" required /></div>
<div class="col-md-6"><x-sos-select label="Section (optional — whole class if blank)" name="section_id" :options="$sections->pluck('name', 'id')" :value="$exam->section_id" placeholder="Whole class" /></div></div>
<div class="row"><div class="col-md-4"><x-sos-input label="Start date" name="start_date" type="date" :value="$exam->start_date?->format('Y-m-d')" required /></div>
<div class="col-md-4"><x-sos-input label="End date" name="end_date" type="date" :value="$exam->end_date?->format('Y-m-d')" required /></div>
<div class="col-md-4"><x-sos-select label="Status" name="status" :options="['draft' => 'Draft', 'scheduled' => 'Scheduled', 'ongoing' => 'Ongoing', 'completed' => 'Completed']" :value="$exam->status" required /></div></div>
<x-sos-input label="Remarks" name="remarks" type="textarea" :value="$exam->remarks" />
<x-sos-button type="submit" variant="primary">{{ isset($exam->id) ? 'Save changes' : 'Create exam' }}</x-sos-button>
<a href="{{ route('exams.index') }}" class="sos-btn sos-btn-secondary">Cancel</a></form></x-sos-card>
@endsection
