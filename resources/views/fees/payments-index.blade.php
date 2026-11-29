@extends('layouts.app')
@section('title', 'Payments & Receipts')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Fees & Finance', 'url' => route('fees.dashboard')], ['label' => 'Payments']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Payments &amp; Receipts</h1><p class="sos-page-subtitle">Every payment has a unique receipt number that is never reused — cancelled receipts stay voided.</p></div>@can('fees.create')<x-sos-button href="{{ route('fees.payments.create') }}" variant="primary" icon="plus">Record payment</x-sos-button>@endcan</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Payments">
<form method="GET" class="row g-2 mb-3">
<div class="col-md-3"><select name="method" class="sos-input"><option value="">All methods</option>@foreach(\App\Models\FeePayment::METHODS as $m)<option value="{{ $m }}" {{ request('method') === $m ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $m)) }}</option>@endforeach</select></div>
<div class="col-md-3"><select name="status" class="sos-input"><option value="">All statuses</option>@foreach(['pending','verified','cancelled','refunded'] as $st)<option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>@endforeach</select></div>
<div class="col-md-3"><input name="search" class="sos-input" placeholder="Search receipt no." value="{{ request('search') }}"></div>
<div class="col-md-2"><x-sos-button type="submit" variant="secondary">Filter</x-sos-button></div></form>
@if($payments->isEmpty())<x-sos-empty-state icon="receipt" title="No payments yet" description="Record the first payment to issue a receipt." />@else
<x-sos-table :headers="['Receipt', 'Student', 'Amount', 'Method', 'Paid on', 'Status', '']">
@foreach($payments as $p)<tr>
<td><a href="{{ route('fees.payments.show', $p) }}">{{ $p->receipt_no }}</a></td>
<td>{{ $p->student?->fullName() ?? '—' }}</td>
<td>{{ \App\Support\Money::format((int)$p->amount_paise) }}</td>
<td>{{ ucfirst(str_replace('_', ' ', $p->method)) }}</td>
<td>{{ $p->paid_at?->format('d M Y') }}</td>
<td>{{ ucfirst($p->status) }}</td>
<td class="text-end"><a href="{{ route('fees.payments.receipt-pdf', $p) }}" class="sos-btn sos-btn-secondary sos-btn-sm">Receipt PDF</a></td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$payments" /></div>@endif</x-sos-card>
@endsection
