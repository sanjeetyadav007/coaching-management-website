@extends('layouts.app')
@section('title', 'Biometric & Face Recognition')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Biometric & Face Recognition']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Biometric & Face Recognition</h1><p class="sos-page-subtitle">Integration-ready only — no recognition provider is connected. Consent and settings are recorded here; attendance still uses manual, QR and ID-card methods.</p></div><a href="{{ route('attendance.index') }}" class="sos-btn sos-btn-secondary">Mark attendance</a></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="alert alert-warning"><strong>Not connected.</strong> Face recognition and biometric attendance are integration-ready only. No recognition service or hardware is configured, so no biometric attendance is recorded. Manual and QR/ID-card check-in remain the working methods. Connecting a provider is a Phase 7 integration task.</div>
<div class="row g-3">
<div class="col-md-5">
@can('attendance.manage')
<x-sos-card title="Integration settings">
<form method="POST" action="{{ route('attendance.biometric.settings') }}">@csrf
<div class="mb-2"><label class="form-label">Provider name</label><input name="biometric_provider" class="sos-input" maxlength="255" placeholder="e.g. ZKTeco / Face++ (not configured)"></div>
<div class="form-check mb-2"><input type="checkbox" name="biometric_face_enabled" value="1" class="form-check-input" id="bf" {{ $faceEnabled ? 'checked' : '' }}><label class="form-check-label" for="bf">Face recognition intended (still not connected)</label></div>
<div class="form-check mb-2"><input type="checkbox" name="biometric_fingerprint_enabled" value="1" class="form-check-input" id="bp" {{ $fingerprintEnabled ? 'checked' : '' }}><label class="form-check-label" for="bp">Fingerprint intended (still not connected)</label></div>
<p class="text-muted small">Connection status: <strong>Not connected</strong> for both methods, regardless of these toggles.</p>
<div class="mt-3"><x-sos-button type="submit" variant="primary">Save settings</x-sos-button></div></form></x-sos-card>
@endcan
@can('attendance.create')
<x-sos-card title="Record consent" class="mt-3">
<p class="text-muted small">Parent authorization for minors is required before any biometric enrolment. Consent is recorded here and can be withdrawn at any time.</p>
<form method="POST" action="{{ route('attendance.biometric.consents.store') }}">@csrf
<div class="row g-3"><div class="col-md-6"><label class="form-label">Student *</label><select name="student_id" class="sos-input" required><option value="">Select student</option>@foreach($students as $st)<option value="{{ $st->id }}">{{ $st->fullName() }} ({{ $st->admission_no }})</option>@endforeach</select></div>
<div class="col-md-3"><label class="form-label">Method *</label><select name="method" class="sos-input"><option value="face">Face</option><option value="fingerprint">Fingerprint</option></select></div>
<div class="col-md-3"><label class="form-label">Consent *</label><select name="status" class="sos-input"><option value="granted">Granted</option><option value="withdrawn">Withdrawn</option></select></div>
<div class="col-12"><label class="form-label">Note</label><input name="note" class="sos-input" maxlength="1000" placeholder="Parent name / authorisation reference"></div></div>
<div class="mt-3"><x-sos-button type="submit" variant="primary">Save consent</x-sos-button></div></form></x-sos-card>
@endcan
</div>
<div class="col-md-7"><x-sos-card title="Consent records">
@if($consents->isEmpty())<x-sos-empty-state icon="shield-check" title="No consent records" description="Consent is recorded per student and method." />@else
<x-sos-table :headers="['Student', 'Method', 'Status', 'Consented', 'Note']">
@foreach($consents as $c)<tr><td>{{ $c->student?->fullName() }}</td><td>{{ ucfirst($c->method) }}</td><td>{{ ucfirst($c->status) }}</td><td>{{ $c->consented_at?->format('d M Y') ?? '—' }}</td><td>{{ $c->note ?? '—' }}</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$consents" /></div>@endif</x-sos-card></div>
</div>
@endsection
