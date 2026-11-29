@extends('layouts.app')
@section('title', 'Fees & Finance')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Fees & Finance']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Fees &amp; Finance</h1><p class="sos-page-subtitle">Collections, outstanding fees and defaulters — all figures from live records.</p></div>
<div class="d-flex gap-2">@can('fees.create')<x-sos-button href="{{ route('fees.payments.create') }}" variant="primary" icon="plus">Record payment</x-sos-button><x-sos-button href="{{ route('fees.generate.form') }}" variant="secondary" icon="calendar-plus">Generate demands</x-sos-button>@endcan</div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<form method="GET" class="row g-2 mb-3"><div class="col-md-4"><select name="academic_session_id" class="sos-input" onchange="this.form.submit()">@foreach($sessions as $s)<option value="{{ $s->id }}" {{ (string)$sessionId === (string)$s->id ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach</select></div></form>
<div class="row g-3 mb-3">
<div class="col-md-3"><x-sos-stat-card label="Collected" :value="\App\Support\Money::format((int)$collection['total_paise'])" icon="wallet" sub="Verified payments in session" :href="route('fees.reports.index', ['type' => 'collection'])" /></div>
<div class="col-md-3"><x-sos-stat-card label="Outstanding" :value="\App\Support\Money::format((int)$outstanding['total_outstanding_paise'])" icon="alert-circle" sub="{{ $outstanding['students_count'] }} student(s) owe fees" :href="route('fees.reports.index', ['type' => 'outstanding'])" /></div>
<div class="col-md-3"><x-sos-stat-card label="Overdue (defaulters)" :value="\App\Support\Money::format((int)$defaulters['total_overdue_paise'])" icon="shield-alert" sub="{{ $defaulters['students_count'] }} defaulter(s)" :href="route('fees.reports.index', ['type' => 'defaulter'])" /></div>
<div class="col-md-3"><x-sos-stat-card label="Fee heads collected" :value="$byHead['rows']->count().' heads'" icon="bar-chart-3" sub="See fee-head report" :href="route('fees.reports.index', ['type' => 'head'])" /></div>
</div>
<div class="row g-3">
<div class="col-lg-7"><x-sos-card title="Collection by fee head">
@if($byHead['rows']->isEmpty())<x-sos-empty-state icon="wallet" title="No collections yet" description="Record a payment or generate demands first." />@else
<x-sos-table :headers="['Fee head', 'Payments', 'Collected']">@foreach($byHead['rows'] as $r)<tr><td>{{ $r->head }}</td><td>{{ $r->payments }}</td><td>{{ \App\Support\Money::format((int)$r->total_paise) }}</td></tr>@endforeach</x-sos-table>@endif</x-sos-card></div>
<div class="col-lg-5"><x-sos-card title="Recent payments">
@if($recentPayments->isEmpty())<x-sos-empty-state icon="receipt" title="No payments yet" description="Payments recorded here will show with their receipt numbers." />@else
<x-sos-table :headers="['Receipt', 'Student', 'Amount']">@foreach($recentPayments as $p)<tr><td><a href="{{ route('fees.payments.show', $p) }}">{{ $p->receipt_no }}</a></td><td>{{ $p->student?->fullName() ?? '—' }}</td><td>{{ \App\Support\Money::format((int)$p->amount_paise) }}</td></tr>@endforeach</x-sos-table>@endif</x-sos-card></div>
</div>
@endsection
