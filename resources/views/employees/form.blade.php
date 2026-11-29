@extends('layouts.app')
@section('title', $employee->exists ? 'Edit staff' : ($isTeacherForm ? 'Register teacher' : 'Register employee'))
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => $isTeacherForm ? 'Teachers' : 'Employees', 'url' => route($isTeacherForm ? 'teachers.index' : 'employees.index')], ['label' => $employee->exists ? 'Edit' : 'Register']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">{{ $employee->exists ? 'Edit staff' : ($isTeacherForm ? 'Register teacher' : 'Register employee') }}</h1><p class="sos-page-subtitle">Staff ID is generated automatically.</p></div></div>
<x-sos-card title="Staff details">
<form action="{{ $employee->exists ? route($isTeacherForm ? 'teachers.update' : 'employees.update', $employee) : route($isTeacherForm ? 'teachers.store' : 'employees.store') }}" method="POST">
    @csrf @if($employee->exists)@method('PUT')@endif
    <input type="hidden" name="employment_type" value="{{ $employee->employment_type }}">
    <div class="row g-3">
        <div class="col-md-6"><x-sos-input label="First name" name="first_name" :value="$employee->first_name" required /></div>
        <div class="col-md-6"><x-sos-input label="Last name" name="last_name" :value="$employee->last_name" /></div>
        <div class="col-md-4"><x-sos-input label="Date of birth" name="date_of_birth" type="date" :value="optional($employee->date_of_birth)->format('Y-m-d')" /></div>
        <div class="col-md-4"><x-sos-select label="Gender" name="gender" :options="['male' => 'Male', 'female' => 'Female', 'other' => 'Other']" :value="$employee->gender" placeholder="Select gender" /></div>
        <div class="col-md-4"><x-sos-input label="Blood group" name="blood_group" :value="$employee->blood_group" /></div>
        <div class="col-md-6"><x-sos-input label="Phone" name="phone" :value="$employee->phone" /></div>
        <div class="col-md-6"><x-sos-input label="Email" name="email" type="email" :value="$employee->email" /></div>
        <div class="col-md-12"><x-sos-input label="Address" name="address" type="textarea" :value="$employee->address" /></div>
        <div class="col-md-6"><x-sos-select label="Department" name="department_id" :options="$departments->pluck('name', 'id')->all()" :value="$employee->department_id" placeholder="Select department" /></div>
        <div class="col-md-6"><x-sos-input label="Designation" name="designation" :value="$employee->designation" required /></div>
        <div class="col-md-12"><x-sos-input label="Qualifications" name="qualifications" type="textarea" :value="$employee->qualifications" hint="Degrees, certifications, one per line." /></div>
        <div class="col-md-4"><x-sos-input label="Experience (years)" name="experience_years" type="number" :value="$employee->experience_years" /></div>
        <div class="col-md-4"><x-sos-input label="Joining date" name="joining_date" type="date" :value="optional($employee->joining_date)->format('Y-m-d')" /></div>
        <div class="col-md-4"><x-sos-input label="Leaving date" name="leaving_date" type="date" :value="optional($employee->leaving_date)->format('Y-m-d')" /></div>
        <div class="col-md-6"><x-sos-select label="Contract type" name="contract_type" :options="['permanent' => 'Permanent', 'contract' => 'Contract', 'probation' => 'Probation', 'part-time' => 'Part-time']" :value="$employee->contract_type" placeholder="Select contract type" /></div>
        <div class="col-md-6"><x-sos-input label="Contract end date" name="contract_end_date" type="date" :value="optional($employee->contract_end_date)->format('Y-m-d')" /></div>
        <div class="col-md-6"><x-sos-input label="Staff category" name="staff_category" :value="$employee->staff_category" hint="e.g. Teaching, Admin, Support" /></div>
        <div class="col-md-6"><x-sos-select label="Linked login account" name="user_id" :options="$users->pluck('name', 'id')->all()" :value="$employee->user_id" placeholder="No linked account" /></div>
        <div class="col-md-6"><x-sos-input label="Emergency contact name" name="emergency_contact_name" :value="$employee->emergency_contact_name" /></div>
        <div class="col-md-6"><x-sos-input label="Emergency contact phone" name="emergency_contact_phone" :value="$employee->emergency_contact_phone" /></div>
        <div class="col-md-6"><x-sos-select label="Status" name="status" :options="['active' => 'Active', 'inactive' => 'Inactive', 'on-leave' => 'On leave', 'resigned' => 'Resigned', 'terminated' => 'Terminated']" :value="$employee->status ?? 'active'" /></div>
    </div>
    <div class="d-flex gap-2 mt-2"><x-sos-button type="submit" variant="primary" icon="save">{{ $employee->exists ? 'Save changes' : 'Register' }}</x-sos-button><a href="{{ route($isTeacherForm ? 'teachers.index' : 'employees.index') }}" class="sos-btn sos-btn-secondary sos-btn-md">Cancel</a></div>
</form>
</x-sos-card>
@endsection
