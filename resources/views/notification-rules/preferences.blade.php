@extends('layouts.app')
@section('title', 'Notification Preferences')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Notification Rules', 'url' => route('notification-rules.index')], ['label' => 'My Preferences']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">My Notification Preferences</h1><p class="sos-page-subtitle">Choose which channels may reach you, and which events you want to hear about.</p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<x-sos-card>
<form method="POST" action="{{ route('notification-rules.preferences.update') }}">
@csrf @method('PUT')
<p class="fw-semibold">Channels</p>
<div class="d-flex gap-3 flex-wrap mb-3">
@foreach(['in_app' => 'In-app', 'email' => 'Email', 'sms' => 'SMS', 'whatsapp' => 'WhatsApp', 'push' => 'Push'] as $ch => $label)<label class="d-flex gap-1 align-items-center"><input type="checkbox" name="{{ $ch }}" value="1" {{ $prefs->$ch ? 'checked' : '' }}> {{ $label }}</label>@endforeach
</div>
<p class="fw-semibold">Events</p>
<div class="d-flex gap-3 flex-wrap mb-3">
@foreach(['student.absent' => 'Student absent', 'fee.due' => 'Fee due', 'fee.overdue' => 'Fee overdue', 'payment.successful' => 'Payment successful', 'result.published' => 'Result published', 'homework.assigned' => 'Homework assigned', 'leave.approved' => 'Leave approved', 'admission.approved' => 'Admission approved'] as $ev => $label)<label class="d-flex gap-1 align-items-center"><input type="checkbox" name="events[{{ $ev }}]" value="1" {{ $prefs->eventEnabled($ev) ? 'checked' : '' }}> {{ $label }}</label>@endforeach
</div>
<x-sos-button type="submit" icon="check">Save Preferences</x-sos-button>
</form>
</x-sos-card>
@endsection
