@extends('layouts.app')
@section('title', $parent->exists ? 'Edit parent' : 'New parent')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Parents', 'url' => route('parents.index')], ['label' => $parent->exists ? 'Edit parent' : 'New parent']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">{{ $parent->exists ? 'Edit parent' : 'New parent' }}</h1><p class="sos-page-subtitle">Link children below. Optionally create a login account for the parent.</p></div></div>
<x-sos-card title="Parent details">
<form action="{{ $parent->exists ? route('parents.update', $parent) : route('parents.store') }}" method="POST">
    @csrf @if($parent->exists)@method('PUT')@endif
    <div class="row g-3">
        <div class="col-md-6"><x-sos-input label="First name" name="first_name" :value="$parent->first_name" required /></div>
        <div class="col-md-6"><x-sos-input label="Last name" name="last_name" :value="$parent->last_name" /></div>
        <div class="col-md-6"><x-sos-input label="Phone" name="phone" :value="$parent->phone" required /></div>
        <div class="col-md-6"><x-sos-input label="Email" name="email" type="email" :value="$parent->email" /></div>
        <div class="col-md-6"><x-sos-input label="Occupation" name="occupation" :value="$parent->occupation" /></div>
        <div class="col-md-6"><x-sos-select label="Communication preference" name="communication_preference" :options="['all' => 'All channels', 'email' => 'Email only', 'sms' => 'SMS only', 'whatsapp' => 'WhatsApp only', 'none' => 'None']" :value="$parent->communication_preference ?? 'all'" /></div>
        <div class="col-md-12"><x-sos-input label="Address" name="address" type="textarea" :value="$parent->address" /></div>
        <div class="col-md-4"><x-sos-input label="City" name="city" :value="$parent->city" /></div>
        <div class="col-md-4"><x-sos-input label="State" name="state" :value="$parent->state" /></div>
        <div class="col-md-4"><x-sos-input label="Pincode" name="pincode" :value="$parent->pincode" /></div>
        <div class="col-md-12">
            <span class="sos-label">Linked children</span>
            <div class="d-flex flex-wrap gap-3">
            @foreach($students as $student)
                <label class="d-flex align-items-center gap-2 small"><input type="checkbox" name="students[]" value="{{ $student->id }}" class="form-check-input m-0" @checked(in_array($student->id, $selectedStudents))> {{ $student->fullName() }} ({{ $student->admission_no }})</label>
            @endforeach
            </div>
        </div>
        @unless($parent->exists)
        <div class="col-md-12"><hr><p class="text-muted small mb-2">Optional: create a login account for this parent (Parent/Guardian role).</p></div>
        <div class="col-md-6"><x-sos-input label="Account email" name="account_email" type="email" /></div>
        <div class="col-md-6"><x-sos-input label="Account password" name="account_password" type="password" hint="Min. 8 characters, mixed case + number." /></div>
        @endunless
    </div>
    <div class="d-flex gap-2 mt-2"><x-sos-button type="submit" variant="primary" icon="save">{{ $parent->exists ? 'Save changes' : 'Create parent' }}</x-sos-button><a href="{{ route('parents.index') }}" class="sos-btn sos-btn-secondary sos-btn-md">Cancel</a></div>
</form>
</x-sos-card>
@endsection
