@extends('layouts.app')
@section('title', 'Record Payment')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Payments', 'url' => route('fees.payments.index')], ['label' => 'Record payment']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Record payment</h1><p class="sos-page-subtitle">Full, partial or advance payment; allocate across several fee heads in one transaction.</p></div></div>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Select student">
<form method="GET" action="{{ route('fees.payments.create') }}" class="row g-2">
<div class="col-md-6"><select name="student_id" class="sos-input" required><option value="">Select student…</option>@foreach($students as $s)<option value="{{ $s->id }}" {{ $selectedStudent?->id === $s->id ? 'selected' : '' }}>{{ $s->fullName() }} ({{ $s->admission_no }}) — {{ $s->schoolClass?->name }} {{ $s->section?->name }}</option>@endforeach</select></div>
<div class="col-md-2"><x-sos-button type="submit" variant="secondary">Load demands</x-sos-button></div></form></x-sos-card>
@if($selectedStudent)
<x-sos-card title="Payment for {{ $selectedStudent->fullName() }}" class="mt-3">
@if($demands->isEmpty())<p class="text-muted">No outstanding demands for this student — anything you record will be held as an advance.</p>@endif
<form method="POST" action="{{ route('fees.payments.store') }}">@csrf
<input type="hidden" name="student_id" value="{{ $selectedStudent->id }}">
<input type="hidden" name="academic_session_id" value="{{ $session?->id }}">
<input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
@if($demands->isNotEmpty())
<x-sos-table :headers="['Fee head', 'Period', 'Due', 'Outstanding', 'Pay (₹)']">
@foreach($demands as $d)<tr><td>{{ $d->fee_head }}</td><td>{{ $d->billing_period }}</td><td>{{ $d->due_date?->format('d M Y') }}</td><td>{{ \App\Support\Money::format($d->outstandingPaise()) }}</td>
<td><input name="allocations[{{ $d->id }}]" type="number" step="0.01" min="0" max="{{ \App\Support\Money::fromPaise($d->outstandingPaise()) }}" class="sos-input" style="max-width:160px" value="{{ \App\Support\Money::fromPaise($d->outstandingPaise()) }}"></td></tr>@endforeach
</x-sos-table>
@endif
<div class="row g-3 mt-1">
<div class="col-md-3"><label class="form-label">Total amount (₹)</label><input name="amount_rupees" type="number" step="0.01" min="0.01" class="sos-input" required></div>
<div class="col-md-3"><label class="form-label">Method</label><select name="method" class="sos-input" required>@foreach(\App\Models\FeePayment::METHODS as $m)<option value="{{ $m }}">{{ ucfirst(str_replace('_', ' ', $m)) }}</option>@endforeach</select></div>
<div class="col-md-3"><label class="form-label">Reference / UPI txn no.</label><input name="reference_no" class="sos-input" maxlength="100"></div>
<div class="col-md-3"><label class="form-label">Paid on</label><input name="paid_at" type="date" class="sos-input" value="{{ now()->format('Y-m-d') }}"></div>
<div class="col-md-3"><label class="form-label">Cheque no. (if cheque)</label><input name="cheque_no" class="sos-input" maxlength="50"></div>
<div class="col-md-3"><label class="form-label">Cheque date</label><input name="cheque_date" type="date" class="sos-input"></div>
<div class="col-md-6"><label class="form-label">Remarks</label><input name="remarks" class="sos-input" maxlength="500"></div>
</div>
<p class="text-muted mt-2">Any amount above the allocated demands is held as an advance. Cheque payments stay <em>pending</em> until verified.</p>
<div class="mt-2"><x-sos-button type="submit" variant="primary">Record payment &amp; issue receipt</x-sos-button></div></form></x-sos-card>
@endif
@endsection
