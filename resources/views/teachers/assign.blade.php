@extends('layouts.app')
@section('title', 'Assign classes')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Teachers', 'url' => route('teachers.index')], ['label' => $employee->fullName(), 'url' => route('teachers.show', $employee)], ['label' => 'Assign']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Assign classes &amp; subjects</h1><p class="sos-page-subtitle">{{ $employee->fullName() }} ({{ $employee->employee_id }})</p></div></div>
<div class="row g-3"><div class="col-12 col-lg-6">
<x-sos-card title="New assignment">
<form action="{{ route('teachers.assign.store', $employee) }}" method="POST">
    @csrf
    <x-sos-select label="Class" name="class_id" :options="$classes->pluck('name', 'id')->all()" placeholder="Select class" required />
    <x-sos-select label="Subject (leave blank for class-teacher assignment)" name="subject_id" :options="$subjects->pluck('name', 'id')->all()" placeholder="Select subject" />
    <x-sos-select label="Assignment type" name="assignment_type" :options="['subject' => 'Subject teacher', 'class-teacher' => 'Class teacher']" required />
    <x-sos-button type="submit" variant="primary" icon="save">Save assignment</x-sos-button>
</form>
</x-sos-card>
</div></div>
@endsection
