@extends('layouts.app')
@section('title', 'Journal Entry ' . $entry->entry_no)
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Journal & Vouchers', 'url' => route('accounting.journals.index')], ['label' => $entry->entry_no]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Journal entry {{ $entry->entry_no }}</h1><p class="sos-page-subtitle">{{ ucfirst($entry->voucher_type) }} · {{ $entry->entry_date->format('d M Y') }} · {{ $entry->narration ?? '—' }}</p></div></div>
<x-sos-card title="Lines">
<x-sos-table :headers="['Account', 'Debit', 'Credit', 'Narration']">
@foreach($entry->lines as $l)<tr><td>{{ $l->account?->name }} ({{ $l->account?->code }})</td><td>{{ \App\Support\Money::format((int)$l->debit_paise) }}</td><td>{{ \App\Support\Money::format((int)$l->credit_paise) }}</td><td>{{ $l->narration ?? '—' }}</td></tr>@endforeach
<tr><td><strong>Total</strong></td><td><strong>{{ \App\Support\Money::format($entry->totalDebitPaise()) }}</strong></td><td><strong>{{ \App\Support\Money::format($entry->totalCreditPaise()) }}</strong></td><td>{{ $entry->isBalanced() ? 'Balanced' : 'NOT BALANCED' }}</td></tr>
</x-sos-table></x-sos-card>
@endsection
