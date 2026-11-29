@extends('layouts.app')
@section('title', 'Fee Ledger — ' . $student->fullName())
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Fee Demands', 'url' => route('fees.demands.index')], ['label' => 'Ledger']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Fee ledger — {{ $student->fullName() }}</h1><p class="sos-page-subtitle">{{ $student->admission_no }} · {{ $student->schoolClass?->name }} {{ $student->section?->name }} · Every figure is computed from real records.</p></div></div>
<form method="GET" class="row g-2 mb-3"><div class="col-md-4"><select name="academic_session_id" class="sos-input" onchange="this.form.submit()">@foreach($sessions as $s)<option value="{{ $s->id }}" {{ (string)$sessionId === (string)$s->id ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach</select></div></form>
<div class="row g-3 mb-3">
<div class="col-md-2"><x-sos-stat-card label="Demanded" :value="\App\Support\Money::format((int)$ledger['demanded_paise'])" icon="file-text" /></div>
<div class="col-md-2"><x-sos-stat-card label="Paid" :value="\App\Support\Money::format((int)$ledger['paid_paise'])" icon="check-circle" /></div>
<div class="col-md-2"><x-sos-stat-card label="Concessions" :value="\App\Support\Money::format((int)$ledger['concession_paise'])" icon="percent" /></div>
<div class="col-md-2"><x-sos-stat-card label="Late fees" :value="\App\Support\Money::format((int)$ledger['late_fee_paise'])" icon="alert-circle" /></div>
<div class="col-md-2"><x-sos-stat-card label="Refunds" :value="\App\Support\Money::format((int)$ledger['refund_paise'])" icon="rotate-ccw" /></div>
<div class="col-md-2"><x-sos-stat-card label="Outstanding" :value="\App\Support\Money::format((int)$ledger['outstanding_paise'])" icon="wallet" /></div>
</div>
<div class="row g-3">
<div class="col-lg-7"><x-sos-card title="Ledger entries">
@if($ledger['entries']->isEmpty())<x-sos-empty-state icon="book-open" title="Ledger is empty" description="Demands, payments, concessions and refunds will appear here as they happen." />@else
<x-sos-table :headers="['Date', 'Type', 'Narration', 'Amount', 'Balance']">
@foreach($ledger['entries'] as $e)<tr><td>{{ $e->created_at->format('d M Y') }}</td><td>{{ ucfirst(str_replace('_', ' ', $e->entry_type)) }}</td><td>{{ $e->narration ?? '—' }}</td><td>{{ \App\Support\Money::format((int)$e->amount_paise) }}</td><td>{{ \App\Support\Money::format((int)$e->balance_paise) }}</td></tr>@endforeach
</x-sos-table>@endif</x-sos-card></div>
<div class="col-lg-5"><x-sos-card title="Demands">
@if($demands->isEmpty())<x-sos-empty-state icon="file-text" title="No demands" description="Generate demands for this session first." />@else
<x-sos-table :headers="['Fee head', 'Period', 'Net', 'Outstanding', 'Status']">
@foreach($demands as $d)<tr><td><a href="{{ route('fees.demands.show', $d) }}">{{ $d->fee_head }}</a></td><td>{{ $d->billing_period }}</td><td>{{ \App\Support\Money::format($d->netAmountPaise()) }}</td><td>{{ \App\Support\Money::format($d->outstandingPaise()) }}</td><td>{{ ucfirst($d->status) }}</td></tr>@endforeach
</x-sos-table>@endif</x-sos-card></div>
</div>
@endsection
