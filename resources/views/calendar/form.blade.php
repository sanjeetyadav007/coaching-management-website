@extends('layouts.app')
@section('title', 'New Calendar Event')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Calendar', 'url' => route('calendar.index')], ['label' => 'New Event']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">New Calendar Event</h1><p class="sos-page-subtitle">Events, meetings, parent-teacher meetings and staff meetings appear on the calendar.</p></div></div>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card>
<form method="POST" action="{{ route('calendar.store') }}">
@csrf
<x-sos-input label="Title" name="title" :required="true" />
<x-sos-input label="Description" name="description" type="textarea" />
<div class="row g-3">
<div class="col-md-4"><label class="sos-label">Date *</label><input type="date" name="event_date" class="sos-input" required value="{{ old('event_date', today()->toDateString()) }}"></div>
<div class="col-md-4"><label class="sos-label">Type *</label><select name="event_type" class="sos-input" required>@foreach(['event' => 'Event', 'meeting' => 'Meeting', 'ptm' => 'Parent-teacher meeting', 'staff_meeting' => 'Staff meeting', 'activity' => 'Activity'] as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="sos-label">Audience</label><select name="audience" class="sos-input"><option value="all">Everyone</option><option value="students">Students</option><option value="parents">Parents</option><option value="teachers">Teachers</option><option value="staff">Staff</option></select></div>
<div class="col-md-4"><label class="sos-label">Start time</label><input type="time" name="start_time" class="sos-input"></div>
<div class="col-md-4"><label class="sos-label">End time</label><input type="time" name="end_time" class="sos-input"></div>
<div class="col-md-4"><x-sos-input label="Location" name="location" /></div>
</div>
<div class="mt-3 d-flex gap-2"><x-sos-button type="submit" icon="check">Add Event</x-sos-button><x-sos-button href="{{ route('calendar.index') }}" variant="secondary">Cancel</x-sos-button></div>
</form>
</x-sos-card>
@endsection
