@extends('layouts.app')
@section('title', $section->exists ? 'Edit section' : 'New section')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Classes', 'url' => route('classes.index')], ['label' => $class->name, 'url' => route('classes.show', $class)], ['label' => $section->exists ? 'Edit section' : 'New section']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">{{ $section->exists ? 'Edit section' : 'New section' }} — {{ $class->name }}</h1></div></div>
<div class="row g-3"><div class="col-12 col-lg-6">
<x-sos-card title="Section details">
<form action="{{ $section->exists ? route('sections.update', [$class, $section]) : route('sections.store', $class) }}" method="POST">
    @csrf @if($section->exists)@method('PUT')@endif
    <x-sos-input label="Section name (e.g. A)" name="name" :value="$section->name" required />
    <x-sos-input label="Capacity" name="capacity" type="number" :value="$section->capacity ?? 40" required />
    <x-sos-input label="Room no." name="room_no" :value="$section->room_no" />
    <x-sos-select label="Class teacher" name="class_teacher_employee_id" :options="$teachers->mapWithKeys(fn($t) => [$t->id => $t->fullName().' ('.$t->employee_id.')'])->all()" :value="$section->class_teacher_employee_id" placeholder="Select class teacher" />
    <x-sos-select label="Status" name="status" :options="['active' => 'Active', 'inactive' => 'Inactive']" :value="$section->status ?? 'active'" />
    <div class="d-flex gap-2"><x-sos-button type="submit" variant="primary" icon="save">{{ $section->exists ? 'Save changes' : 'Create section' }}</x-sos-button><a href="{{ route('classes.show', $class) }}" class="sos-btn sos-btn-secondary sos-btn-md">Cancel</a></div>
</form>
</x-sos-card>
</div></div>
@endsection
