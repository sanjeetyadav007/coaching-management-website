@extends('layouts.app')
@section('title', 'Bank Reconciliation')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Accounting', 'url' => route('accounting.dashboard')], ['label' => 'Bank Reconciliation']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Bank Reconciliation</h1><p class="sos-page-subtitle">Match the book balance of a cash/bank account against the bank statement.</p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="row g-3">
<div class="col-lg-8"><x-sos-card title="Reconciliations">
@if($rows->isEmpty())<x-sos-empty-state icon="landmark" title="No reconciliations yet" description="Reconcile a bank account against its statement to find differences." />@else
<x-sos-table :headers="['Account', 'Statement date', 'Statement', 'Book', 'Difference', 'Status']">
@foreach($rows as $r)<tr><td>{{ $r->account?->name }}</td><td>{{ $r->statement_date->format('d M Y') }}</td><td>{{ \App\Support\Money::format((int)$r->statement_balance_paise) }}</td><td>{{ \App\Support\Money::format((int)$r->book_balance_paise) }}</td><td>{{ \App\Support\Money::format((int)$r->difference_paise) }}</td><td>{{ ucfirst($r->status) }}</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$rows" /></div>@endif</x-sos-card></div>
<div class="col-lg-4">@can('accounting.create')<x-sos-card title="New reconciliation">
<form method="POST" action="{{ route('accounting.reconciliations.store') }}">@csrf
<div class="mb-2"><label class="form-label">Cash / bank account</label><select name="account_id" class="sos-input" required>@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->code }} — {{ $a->name }}</option>@endforeach</select></div>
<div class="mb-2"><label class="form-label">Statement date</label><input name="statement_date" type="date" class="sos-input" required value="{{ now()->format('Y-m-d') }}"></div>
<div class="mb-2"><label class="form-label">Statement balance (₹)</label><input name="statement_balance_rupees" type="number" step="0.01" class="sos-input" required></div>
<div class="mb-3"><label class="form-label">Notes</label><input name="notes" class="sos-input" maxlength="500"></div>
<x-sos-button type="submit" variant="primary">Reconcile</x-sos-button></form></x-sos-card>@endcan</div>
</div>
@endsection
