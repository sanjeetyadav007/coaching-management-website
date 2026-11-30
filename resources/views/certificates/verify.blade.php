@extends('layouts.guest')
@section('title', 'Verify Certificate')
@section('content')
<div class="container py-5" style="max-width: 640px;">
<h1>Verify a Certificate</h1>
<p class="text-muted">Enter a certificate number or verification code to check whether a certificate is genuine.</p>
<form method="GET" action="{{ route('certificates.verify') }}" class="row g-2 mb-4">
<div class="col-9"><input name="number" class="sos-input" placeholder="e.g. CERT-BON-2026-00001" value="{{ $query }}" required></div>
<div class="col-3"><button class="sos-btn sos-btn-primary" type="submit">Verify</button></div></form>
@if($searched)
  @if($certificate && $certificate->status === 'active')
    <div class="alert alert-success"><strong>Valid certificate.</strong><br>
    {{ \App\Services\CertificateService::TYPES[$certificate->type] ?? $certificate->type }} — {{ $certificate->certificate_no }}<br>
    Issued to {{ $certificate->student?->fullName() }} on {{ $certificate->issued_date->format('d M Y') }} by {{ $certificate->school?->name ?? 'the school' }}.</div>
  @elseif($certificate)
    <div class="alert alert-danger"><strong>This certificate has been revoked.</strong><br>{{ $certificate->certificate_no }} is no longer valid.</div>
  @else
    <div class="alert alert-danger"><strong>No certificate found</strong> for “{{ $query }}”. Check the number or verification code and try again.</div>
  @endif
@endif
</div>
@endsection
