@extends('layouts.app')
@section('title', 'General Ledger')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Accounting', 'url' => route('accounting.dashboard')], ['label' => 'General Ledger']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">General Ledger</h1><p class="sos-page-subtitle">Running balance per account, from posted journal entries.</p></div></div>
<x-sos-card title="Select account">
<form method="GET" class="row g-2"><div class="col-md-6"><select name="account_id" class="sos-input" onchange="if(this.value) window.location='{{ route('accounting.ledger') }}/'+this.value"><option value="">Select an account…</option>@foreach($accounts as $a)<option value="{{ $a->id }}" {{ $account?->id === $a->id ? 'selected' : '' }}>{{ $a->code }} — {{ $a->name }}</option>@endforeach</select></div></form></x-sos-card>
@if($account)
<x-sos-card :title="$account->code.' — '.$account->name" class="mt-3">
<p><strong>Balance:</strong> {{ \App\Support\Money::format((int)$balance) }} ({{ ucfirst($account->type) }})</p>
@if($lines->isEmpty())<x-sos-empty-state icon="book-open" title="No entries" description="No posted journal lines for this account yet." />@else
<x-sos-table :headers="['Date', 'Entry', 'Debit', 'Credit', 'Running balance']">
@foreach($lines as $l)<tr><td>{{ $l->journalEntry?->entry_date?->format('d M Y') }}</td><td>{{ $l->journalEntry?->entry_no }}</td><td>{{ \App\Support\Money::format((int)$l->debit_paise) }}</td><td>{{ \App\Support\Money::format((int)$l->credit_paise) }}</td><td>{{ \App\Support\Money::format((int)$l->running_paise) }}</td></tr>@endforeach
</x-sos-table>@endif</x-sos-card>
@endif
@endsection
