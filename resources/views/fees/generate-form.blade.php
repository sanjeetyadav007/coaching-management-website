@extends('layouts.app')
@section('title', 'Generate Fee Demands')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Fee Demands', 'url' => route('fees.demands.index')], ['label' => 'Generate']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Generate monthly demands</h1><p class="sos-page-subtitle">Creates demands from active fee structures. Re-running the same month is safe — existing demands are skipped (unique constraint).</p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="row g-3"><div class="col-lg-6">
<x-sos-card title="Generate demands">
<form method="POST" action="{{ route('fees.generate') }}">@csrf
<div class="mb-2"><label class="form-label">Academic session</label><select name="academic_session_id" class="sos-input" required>@foreach($sessions as $s)<option value="{{ $s->id }}" {{ $s->is_current ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach</select></div>
<div class="mb-3"><label class="form-label">Billing month</label><input name="billing_month" type="month" class="sos-input" required value="{{ now()->format('Y-m') }}"></div>
<x-sos-button type="submit" variant="primary">Generate demands</x-sos-button></form></x-sos-card></div>
<div class="col-lg-6">
<x-sos-card title="Apply late fees">
<form method="POST" action="{{ route('fees.late-fees.apply') }}">@csrf
<div class="mb-3"><label class="form-label">Academic session</label><select name="academic_session_id" class="sos-input" required>@foreach($sessions as $s)<option value="{{ $s->id }}" {{ $s->is_current ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach</select></div>
<p class="text-muted">Recomputes late fees on all overdue demands using each structure's fine rule and grace period.</p>
<x-sos-button type="submit" variant="secondary">Apply late fees</x-sos-button></form></x-sos-card>
<x-sos-card title="Send fee reminders" class="mt-3">
<form method="POST" action="{{ route('fees.reminders') }}">@csrf
<div class="mb-3"><label class="form-label">Academic session</label><select name="academic_session_id" class="sos-input" required>@foreach($sessions as $s)<option value="{{ $s->id }}" {{ $s->is_current ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach</select></div>
<p class="text-muted">Sends an in-app notification to the parents of every defaulter. SMS / email / WhatsApp arrive in Phase 6.</p>
<x-sos-button type="submit" variant="secondary">Send reminders</x-sos-button></form></x-sos-card>
</div></div>
@endsection
