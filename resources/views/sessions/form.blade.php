@extends('layouts.app')
@section('title', $session->exists ? 'Edit session' : 'New session')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Academic sessions', 'url' => route('sessions.index')], ['label' => $session->exists ? 'Edit session' : 'New session']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">{{ $session->exists ? 'Edit session' : 'New academic session' }}</h1></div></div>
<div class="row g-3"><div class="col-12 col-lg-6">
<x-sos-card title="Session details">
<form action="{{ $session->exists ? route('sessions.update', $session) : route('sessions.store') }}" method="POST">
    @csrf @if($session->exists)@method('PUT')@endif
    <x-sos-input label="Session name (e.g. 2027-2028)" name="name" :value="$session->name" required />
    <x-sos-input label="Start date" name="start_date" type="date" :value="optional($session->start_date)->format('Y-m-d')" required />
    <x-sos-input label="End date" name="end_date" type="date" :value="optional($session->end_date)->format('Y-m-d')" required />
    <x-sos-select label="Status" name="status" :options="['active' => 'Active', 'upcoming' => 'Upcoming', 'closed' => 'Closed']" :value="$session->status ?? 'active'" />
    <label class="d-flex align-items-center gap-2 mb-3"><input type="checkbox" name="is_current" value="1" class="form-check-input m-0" @checked($session->is_current)> Make this the current session</label>
    <div class="d-flex gap-2"><x-sos-button type="submit" variant="primary" icon="save">{{ $session->exists ? 'Save changes' : 'Create session' }}</x-sos-button><a href="{{ route('sessions.index') }}" class="sos-btn sos-btn-secondary sos-btn-md">Cancel</a></div>
</form>
</x-sos-card>
</div></div>
@endsection
