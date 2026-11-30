@extends('layouts.app')
@section('title', 'Add Subject to ' . ($exam->name))
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Examinations', 'url' => route('exams.index')], ['label' => $exam->name, 'url' => route('exams.show', $exam)], ['label' => 'Add subject']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Add Subject to {{ $exam->name }}</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Subject & schedule">
<form method="POST" action="{{ route('exams.subjects.store', $exam) }}">@csrf
<x-sos-select label="Subject" name="subject_id" :options="$subjects->pluck('name', 'id')" required />
<div class="row"><div class="col-md-6"><x-sos-input label="Maximum marks" name="max_marks" type="number" :value="$subject->max_marks" required /></div>
<div class="col-md-6"><x-sos-input label="Passing marks" name="passing_marks" type="number" :value="$subject->passing_marks" required /></div></div>
<div class="row"><div class="col-md-4"><x-sos-input label="Exam date" name="exam_date" type="date" /></div>
<div class="col-md-4"><x-sos-input label="Start time" name="start_time" type="time" /></div>
<div class="col-md-4"><x-sos-input label="End time" name="end_time" type="time" /></div></div>
<div class="row"><div class="col-md-6"><x-sos-select label="Exam room" name="classroom_id" :options="$classrooms->pluck('name', 'id')" placeholder="No room assigned" /></div>
<div class="col-md-6"><x-sos-select label="Invigilator" name="invigilator_employee_id" :options="$employees->mapWithKeys(fn($e) => [$e->id => $e->fullName()])" placeholder="No invigilator assigned" /></div></div>
<x-sos-button type="submit" variant="primary">Add subject</x-sos-button>
<a href="{{ route('exams.show', $exam) }}" class="sos-btn sos-btn-secondary">Cancel</a></form></x-sos-card>
@endsection
