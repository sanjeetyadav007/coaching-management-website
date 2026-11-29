@extends('layouts.app')
@section('title', $subject->exists ? 'Edit subject' : 'New subject')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Subjects', 'url' => route('subjects.index')], ['label' => $subject->exists ? 'Edit subject' : 'New subject']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">{{ $subject->exists ? 'Edit subject' : 'New subject' }}</h1></div></div>
<div class="row g-3"><div class="col-12 col-lg-6">
<x-sos-card title="Subject details">
<form action="{{ $subject->exists ? route('subjects.update', $subject) : route('subjects.store') }}" method="POST">
    @csrf @if($subject->exists)@method('PUT')@endif
    <x-sos-input label="Name" name="name" :value="$subject->name" required />
    <x-sos-input label="Code (e.g. ENG)" name="code" :value="$subject->code" required />
    <x-sos-select label="Type" name="type" :options="['core' => 'Core', 'elective' => 'Elective', 'practical' => 'Practical', 'activity' => 'Activity']" :value="$subject->type ?? 'core'" required />
    <x-sos-select label="Department" name="department_id" :options="$departments->pluck('name', 'id')->all()" :value="$subject->department_id" placeholder="Select department" />
    <x-sos-select label="Subject group" name="subject_group_id" :options="$groups->pluck('name', 'id')->all()" :value="$subject->subject_group_id" placeholder="No group" />
    <x-sos-select label="Status" name="status" :options="['active' => 'Active', 'inactive' => 'Inactive']" :value="$subject->status ?? 'active'" />
    <div class="d-flex gap-2"><x-sos-button type="submit" variant="primary" icon="save">{{ $subject->exists ? 'Save changes' : 'Create subject' }}</x-sos-button><a href="{{ route('subjects.index') }}" class="sos-btn sos-btn-secondary sos-btn-md">Cancel</a></div>
</form>
</x-sos-card>
</div></div>
@endsection
