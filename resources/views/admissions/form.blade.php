@extends('layouts.app')
@section('title', $admission->exists ? 'Edit application' : 'New application')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Admissions', 'url' => route('admissions.index')], ['label' => $admission->exists ? 'Edit application' : 'New application']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">{{ $admission->exists ? 'Edit application' : 'New enquiry / application' }}</h1><p class="sos-page-subtitle">Application number is generated automatically.</p></div></div>
<x-sos-card title="Application details">
<form action="{{ $admission->exists ? route('admissions.update', $admission) : route('admissions.store') }}" method="POST">
    @csrf @if($admission->exists)@method('PUT')@endif
    <div class="row g-3">
        <div class="col-md-6"><x-sos-input label="First name" name="first_name" :value="$admission->first_name" required /></div>
        <div class="col-md-6"><x-sos-input label="Last name" name="last_name" :value="$admission->last_name" /></div>
        <div class="col-md-4"><x-sos-select label="Gender" name="gender" :options="['male' => 'Male', 'female' => 'Female', 'other' => 'Other']" :value="$admission->gender" placeholder="Select gender" /></div>
        <div class="col-md-4"><x-sos-input label="Date of birth" name="date_of_birth" type="date" :value="optional($admission->date_of_birth)->format('Y-m-d')" /></div>
        <div class="col-md-4"><x-sos-select label="Applied class" name="class_id" :options="$classes->pluck('name', 'id')->all()" :value="$admission->class_id" placeholder="Select class" /></div>
        <div class="col-md-6"><x-sos-input label="Phone" name="phone" :value="$admission->phone" /></div>
        <div class="col-md-6"><x-sos-input label="Email" name="email" type="email" :value="$admission->email" /></div>
        <div class="col-md-6"><x-sos-input label="Father's name" name="father_name" :value="$admission->father_name" /></div>
        <div class="col-md-6"><x-sos-input label="Father's phone" name="father_phone" :value="$admission->father_phone" /></div>
        <div class="col-md-6"><x-sos-input label="Mother's name" name="mother_name" :value="$admission->mother_name" /></div>
        <div class="col-md-6"><x-sos-input label="Mother's phone" name="mother_phone" :value="$admission->mother_phone" /></div>
        <div class="col-md-6"><x-sos-input label="Previous school" name="previous_school" :value="$admission->previous_school" /></div>
        <div class="col-md-6"><x-sos-input label="Admission fee (₹)" name="admission_fee" type="number" step="0.01" :value="$admission->admission_fee" /></div>
        <div class="col-md-6"><x-sos-select label="Status" name="status" :options="collect(\App\Models\Admission::STATUSES)->mapWithKeys(fn($s) => [$s => ucfirst(str_replace('_', ' ', $s))])->all()" :value="$admission->status ?? 'enquiry'" /></div>
        <div class="col-md-12"><x-sos-input label="Notes" name="notes" type="textarea" :value="$admission->notes" /></div>
    </div>
    <div class="d-flex gap-2 mt-2"><x-sos-button type="submit" variant="primary" icon="save">{{ $admission->exists ? 'Save changes' : 'Register application' }}</x-sos-button><a href="{{ route('admissions.index') }}" class="sos-btn sos-btn-secondary sos-btn-md">Cancel</a></div>
</form>
</x-sos-card>
@endsection
