@extends('layouts.app')
@section('title', $student->exists ? 'Edit student' : 'Register student')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Students', 'url' => route('students.index')], ['label' => $student->exists ? 'Edit student' : 'Register student']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">{{ $student->exists ? 'Edit student' : 'Register student' }}</h1><p class="sos-page-subtitle">Admission number and student ID are generated automatically. Duplicates (same name + date of birth + parent phone) are flagged.</p></div></div>
@if($errors->has('duplicate'))<div class="alert alert-warning">{{ $errors->first('duplicate') }}</div>@endif
<x-sos-card title="Student details">
<form action="{{ $student->exists ? route('students.update', $student) : route('students.store') }}" method="POST" enctype="multipart/form-data">
    @csrf @if($student->exists)@method('PUT')@endif
    <div class="row g-3">
        <div class="col-md-6"><x-sos-input label="First name" name="first_name" :value="$student->first_name" required /></div>
        <div class="col-md-6"><x-sos-input label="Last name" name="last_name" :value="$student->last_name" /></div>
        <div class="col-md-4"><x-sos-select label="Gender" name="gender" :options="['male' => 'Male', 'female' => 'Female', 'other' => 'Other']" :value="$student->gender" placeholder="Select gender" /></div>
        <div class="col-md-4"><x-sos-input label="Date of birth" name="date_of_birth" type="date" :value="optional($student->date_of_birth)->format('Y-m-d')" /></div>
        <div class="col-md-4"><x-sos-input label="Blood group" name="blood_group" :value="$student->blood_group" hint="e.g. O+" /></div>
        <div class="col-md-6"><x-sos-input label="Phone" name="phone" :value="$student->phone" /></div>
        <div class="col-md-6"><x-sos-input label="Email" name="email" type="email" :value="$student->email" /></div>
        <div class="col-md-12"><x-sos-input label="Address" name="address" type="textarea" :value="$student->address" /></div>
        <div class="col-md-4"><x-sos-input label="City" name="city" :value="$student->city" /></div>
        <div class="col-md-4"><x-sos-input label="State" name="state" :value="$student->state" /></div>
        <div class="col-md-4"><x-sos-input label="Pincode" name="pincode" :value="$student->pincode" /></div>
        <div class="col-md-4"><x-sos-select label="Class" name="class_id" :options="$classes->pluck('name', 'id')->all()" :value="$student->class_id" placeholder="Select class" required /></div>
        <div class="col-md-4"><x-sos-select label="Section" name="section_id" :options="$sections->pluck('name', 'id')->all()" :value="$student->section_id" placeholder="Select section" /></div>
        <div class="col-md-4"><x-sos-input label="House" name="house" :value="$student->house" hint="e.g. Red, Blue" /></div>
        <div class="col-md-6"><x-sos-input label="Previous school" name="previous_school" :value="$student->previous_school" /></div>
        <div class="col-md-6"><x-sos-input label="Previous class" name="previous_class" :value="$student->previous_class" /></div>
        <div class="col-md-6"><x-sos-input label="Emergency contact name" name="emergency_contact_name" :value="$student->emergency_contact_name" /></div>
        <div class="col-md-6"><x-sos-input label="Emergency contact phone" name="emergency_contact_phone" :value="$student->emergency_contact_phone" /></div>
        <div class="col-md-6"><x-sos-input label="Admission date" name="admission_date" type="date" :value="optional($student->admission_date)->format('Y-m-d')" /></div>
        <div class="col-md-6"><x-sos-select label="Status" name="status" :options="['active' => 'Active', 'inactive' => 'Inactive', 'transferred' => 'Transferred', 'withdrawn' => 'Withdrawn', 'alumni' => 'Alumni', 'suspended' => 'Suspended']" :value="$student->status ?? 'active'" /></div>
        <div class="col-md-12"><x-sos-input label="Medical information (restricted — visible only to authorised roles)" name="medical_info" type="textarea" :value="$student->medical_info" hint="Allergies, conditions, medication. Only senior staff and the class teacher can view this." /></div>
        <div class="col-md-6"><x-sos-input label="Photograph (JPG/PNG, max 2 MB)" name="photo" type="file" /></div>
        @if($errors->has('duplicate'))
        <div class="col-md-12"><label class="d-flex align-items-center gap-2"><input type="checkbox" name="confirm_duplicate" value="1" class="form-check-input m-0"> Create anyway — I checked, this is not a duplicate.</label></div>
        @endif
    </div>
    <div class="d-flex gap-2 mt-2"><x-sos-button type="submit" variant="primary" icon="save">{{ $student->exists ? 'Save changes' : 'Register student' }}</x-sos-button><a href="{{ route('students.index') }}" class="sos-btn sos-btn-secondary sos-btn-md">Cancel</a></div>
</form>
</x-sos-card>
@endsection
