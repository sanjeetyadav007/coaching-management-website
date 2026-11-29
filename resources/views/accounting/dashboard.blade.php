@extends('layouts.app')
@section('title', 'Accounting')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Accounting']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Accounting</h1><p class="sos-page-subtitle">Double-entry ledger — demands are never income; only cash received is posted.</p></div>
<div class="d-flex gap-2"><x-sos-button href="{{ route('accounting.journals.create') }}" variant="primary" icon="plus">New journal entry</x-sos-button><x-sos-button href="{{ route('accounting.trial-balance') }}" variant="secondary">Trial balance</x-sos-button></div></div>
<div class="row g-3 mb-3">
<div class="col-md-3"><x-sos-stat-card label="Income" :value="\App\Support\Money::format((int)$pl['income_paise'])" icon="trending-up" /></div>
<div class="col-md-3"><x-sos-stat-card label="Expenses" :value="\App\Support\Money::format((int)$pl['expense_paise'])" icon="trending-down" /></div>
<div class="col-md-3"><x-sos-stat-card label="Profit / (loss)" :value="\App\Support\Money::format((int)$pl['profit_paise'])" icon="bar-chart-3" /></div>
<div class="col-md-3"><x-sos-stat-card label="Trial balance" :value="$trial['balanced'] ? 'Balanced' : 'OUT OF BALANCE'" icon="scale" sub="Debits = credits" :href="route('accounting.trial-balance')" /></div>
</div>
<div class="row g-3">
<div class="col-lg-6"><x-sos-card title="Cash & bank balances">
<x-sos-table :headers="['Account', 'Balance']">@foreach($cashAccounts as $c)<tr><td>{{ $c['account']->name }} ({{ $c['account']->code }})</td><td>{{ \App\Support\Money::format((int)$c['balance_paise']) }}</td></tr>@endforeach</x-sos-table>
<p class="mt-2 text-muted">Cash flow in period: in {{ \App\Support\Money::format((int)$cash['in_paise']) }} · out {{ \App\Support\Money::format((int)$cash['out_paise']) }} · net {{ \App\Support\Money::format((int)$cash['net_paise']) }}</p>
</x-sos-card></div>
<div class="col-lg-6"><x-sos-card title="Recent journal entries">
@if($recent->isEmpty())<x-sos-empty-state icon="book-open" title="No journal entries yet" description="Fee payments post balanced entries automatically." />@else
<x-sos-table :headers="['Entry', 'Type', 'Date', 'Narration']">@foreach($recent as $e)<tr><td><a href="{{ route('accounting.journals.show', $e) }}">{{ $e->entry_no }}</a></td><td>{{ ucfirst($e->voucher_type) }}</td><td>{{ $e->entry_date->format('d M Y') }}</td><td>{{ $e->narration ?? '—' }}</td></tr>@endforeach</x-sos-table>@endif</x-sos-card></div>
</div>
@endsection
