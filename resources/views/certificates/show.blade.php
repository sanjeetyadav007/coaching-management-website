@extends('layouts.app')
@section('title', 'Certificate ' . ($certificate->certificate_no))
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Certificates', 'url' => route('certificates.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Certificate {{ $certificate->certificate_no }}</h1><p class="sos-page-subtitle"></p></div><a href="{{ route('certificates.pdf', $certificate) }}" class="sos-btn sos-btn-primary">Download PDF</a>
@can('certificates.manage')@if($certificate->status === 'active')<form method="POST" action="{{ route('certificates.revoke', $certificate) }}" class="d-inline" onsubmit="return confirm('Revoke this certificate? It will fail verification.')">@csrf<button class="sos-btn sos-btn-secondary" type="submit">Revoke</button></form>@endif @endcan</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="{{ \App\Services\CertificateService::TYPES[$certificate->type] ?? $certificate->type }}">
<p><strong>Certificate no:</strong> {{ $certificate->certificate_no }} &nbsp; <strong>Verification code:</strong> {{ $certificate->verification_code }} &nbsp; <strong>Status:</strong> {{ ucfirst($certificate->status) }}</p>
<p><strong>Student:</strong> {{ $certificate->student?->fullName() }} ({{ $certificate->student?->admission_no }}) &nbsp; <strong>Class:</strong> {{ $certificate->student?->schoolClass?->name ?? '—' }}</p>
<p><strong>Issued:</strong> {{ $certificate->issued_date->format('d M Y') }}</p>
<p><strong>Verify publicly:</strong> <a href="{{ route('certificates.verify', ['number' => $certificate->certificate_no]) }}">{{ route('certificates.verify', ['number' => $certificate->certificate_no]) }}</a></p></x-sos-card>
@endsection
