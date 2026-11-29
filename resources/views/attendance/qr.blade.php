@extends('layouts.app')
@section('title', 'QR Check-in')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'QR Check-in']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">QR Check-in</h1><p class="sos-page-subtitle">Mark a student present by scanning their ID-card QR code (or typing the student / admission ID).</p></div><a href="{{ route('attendance.index') }}" class="sos-btn sos-btn-secondary">Manual marking</a></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="QR / ID-card check-in">
<p class="text-muted">The ID-card QR payload looks like <code>SCHOOLOS:STUDENT:STU-2026-0001|ADM-2026-0001|Name</code>. Paste the scanned text, or just the student ID (STU-…) / admission number (ADM-…). The student is marked present for today with method “qr”.</p>
<form method="POST" action="{{ route('attendance.qr.store') }}">@csrf
<div class="row g-3"><div class="col-md-8"><label class="form-label">QR payload / student ID *</label><input name="qr_payload" class="sos-input" required maxlength="500" placeholder="SCHOOLOS:STUDENT:STU-… or STU-2026-0001" autofocus></div>
<div class="col-md-4"><label class="form-label">Date</label><input type="date" name="date" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" class="sos-input"></div></div>
<div class="mt-3"><x-sos-button type="submit" variant="primary">Check in</x-sos-button></div></form></x-sos-card>
@endsection
