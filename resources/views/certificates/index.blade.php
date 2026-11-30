@extends('layouts.app')
@section('title', 'Certificates')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Certificates', 'url' => route('certificates.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Certificates</h1><p class="sos-page-subtitle">Unique certificate numbers, templates, PDF generation and public verification.</p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Issue a certificate">
@can('certificates.create')<form method="POST" action="{{ route('certificates.store') }}" class="row g-2">@csrf
<div class="col-md-4"><select name="student_id" class="sos-input" required><option value="">Student</option>@foreach($students as $s)<option value="{{ $s->id }}">{{ $s->fullName() }} ({{ $s->admission_no }})</option>@endforeach</select></div>
<div class="col-md-4"><select name="type" class="sos-input" required>@foreach($types as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></div>
<div class="col-md-4"><x-sos-button type="submit" variant="primary">Issue certificate</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Issued certificates">
<form method="GET" class="row g-2 mb-3"><div class="col-md-3"><select name="type" class="sos-input"><option value="">All types</option>@foreach($types as $key => $label)<option value="{{ $key }}" {{ request('type') === $key ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
<div class="col-md-3"><select name="status" class="sos-input"><option value="">All statuses</option>@foreach(['active','revoked'] as $st)<option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>@endforeach</select></div>
<div class="col-md-3"><input name="search" class="sos-input" placeholder="Certificate no." value="{{ request('search') }}"></div>
<div class="col-md-3"><x-sos-button type="submit" variant="secondary">Filter</x-sos-button></div></form>
@if($certificates->isEmpty())<x-sos-empty-state icon="award" title="No certificates issued" description="Issue bonafide, transfer, leaving, character, study, fee, admission or custom certificates." />@else
<x-sos-table :headers="['Certificate no.', 'Type', 'Student', 'Issued', 'Status', '']">
@foreach($certificates as $c)<tr><td>{{ $c->certificate_no }}</td><td>{{ $types[$c->type] ?? $c->type }}</td><td>{{ $c->student?->fullName() ?? '—' }}</td><td>{{ $c->issued_date->format('d M Y') }}</td><td>{{ ucfirst($c->status) }}</td>
<td class="text-end"><a href="{{ route('certificates.show', $c) }}" class="sos-btn sos-btn-secondary sos-btn-sm">Open</a> <a href="{{ route('certificates.pdf', $c) }}" class="sos-btn sos-btn-secondary sos-btn-sm">PDF</a></td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$certificates" /></div>@endif</x-sos-card>
@endsection
