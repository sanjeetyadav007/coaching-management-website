@extends('layouts.app')
@section('title', $class->exists ? 'Edit class' : 'New class')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Classes', 'url' => route('classes.index')], ['label' => $class->exists ? 'Edit class' : 'New class']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">{{ $class->exists ? 'Edit class' : 'New class' }}</h1></div></div>
<div class="row g-3"><div class="col-12 col-lg-6">
<x-sos-card title="Class details">
<form action="{{ $class->exists ? route('classes.update', $class) : route('classes.store') }}" method="POST">
    @csrf @if($class->exists)@method('PUT')@endif
    <x-sos-select label="Class" name="name" :options="collect($levels)->mapWithKeys(fn($l) => [str_starts_with($l, 'Class') || in_array($l, ['Nursery','LKG','UKG']) ? (str_starts_with($l, 'Class') ? $l : $l) : $l => $l])->all()" :value="$class->name" placeholder="Select class level" required />
    <x-sos-input label="Numeric level (Nursery–UKG leave blank, Class 1–12 use 1–12)" name="numeric_level" type="number" :value="$class->numeric_level" />
    <x-sos-select label="Academic session" name="academic_session_id" :options="$sessions->pluck('name', 'id')->all()" :value="$class->academic_session_id ?? $session?->id" placeholder="Select session" required />
    <x-sos-input label="Capacity" name="capacity" type="number" :value="$class->capacity ?? 40" required />
    <x-sos-select label="Status" name="status" :options="['active' => 'Active', 'inactive' => 'Inactive']" :value="$class->status ?? 'active'" />
    <div class="d-flex gap-2"><x-sos-button type="submit" variant="primary" icon="save">{{ $class->exists ? 'Save changes' : 'Create class' }}</x-sos-button><a href="{{ route('classes.index') }}" class="sos-btn sos-btn-secondary sos-btn-md">Cancel</a></div>
</form>
</x-sos-card>
</div></div>
@endsection
