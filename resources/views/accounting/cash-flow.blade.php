@extends('layouts.app')
@section('title', 'Cash Flow')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Accounting', 'url' => route('accounting.dashboard')], ['label' => 'Cash Flow']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Cash Flow</h1><p class="sos-page-subtitle">Cash and bank movement for the selected period.</p></div></div>
<x-sos-card title="Cash flow">
<form method="GET" class="row g-2 mb-3"><div class="col-md-3"><input name="from" type="date" class="sos-input" value="{{ $from }}"></div><div class="col-md-3"><input name="to" type="date" class="sos-input" value="{{ $to }}"></div><div class="col-md-2"><x-sos-button type="submit" variant="secondary">Filter</x-sos-button></div></form>
<x-sos-table :headers="['Item', 'Amount']">
<tr><td>Opening cash &amp; bank</td><td>{{ \App\Support\Money::format((int)$cash['opening_paise']) }}</td></tr>
<tr><td>Cash in</td><td>{{ \App\Support\Money::format((int)$cash['in_paise']) }}</td></tr>
<tr><td>Cash out</td><td>{{ \App\Support\Money::format((int)$cash['out_paise']) }}</td></tr>
<tr><td><strong>Net cash flow</strong></td><td><strong>{{ \App\Support\Money::format((int)$cash['net_paise']) }}</strong></td></tr>
<tr><td><strong>Closing cash &amp; bank</strong></td><td><strong>{{ \App\Support\Money::format((int)$cash['closing_paise']) }}</strong></td></tr>
</x-sos-table></x-sos-card>
@endsection
