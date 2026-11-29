@extends('layouts.app')
@section('title', 'Profit & Loss')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Accounting', 'url' => route('accounting.dashboard')], ['label' => 'Profit & Loss']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Profit &amp; Loss</h1><p class="sos-page-subtitle">Income minus expenses for the selected period.</p></div></div>
<x-sos-card title="Profit & loss">
<form method="GET" class="row g-2 mb-3"><div class="col-md-3"><input name="from" type="date" class="sos-input" value="{{ $from }}"></div><div class="col-md-3"><input name="to" type="date" class="sos-input" value="{{ $to }}"></div><div class="col-md-2"><x-sos-button type="submit" variant="secondary">Filter</x-sos-button></div></form>
<h5>Income</h5>
<x-sos-table :headers="['Account', 'Amount']">@foreach($incomeRows as $r)<tr><td>{{ $r['account']->code }} — {{ $r['account']->name }}</td><td>{{ \App\Support\Money::format((int)$r['balance_paise']) }}</td></tr>@endforeach
<tr><td><strong>Total income</strong></td><td><strong>{{ \App\Support\Money::format((int)$pl['income_paise']) }}</strong></td></tr></x-sos-table>
<h5 class="mt-3">Expenses</h5>
<x-sos-table :headers="['Account', 'Amount']">@foreach($expenseRows as $r)<tr><td>{{ $r['account']->code }} — {{ $r['account']->name }}</td><td>{{ \App\Support\Money::format((int)$r['balance_paise']) }}</td></tr>@endforeach
<tr><td><strong>Total expenses</strong></td><td><strong>{{ \App\Support\Money::format((int)$pl['expense_paise']) }}</strong></td></tr></x-sos-table>
<p class="mt-3"><strong>Net profit / (loss): {{ \App\Support\Money::format((int)$pl['profit_paise']) }}</strong></p>
</x-sos-card>
@endsection
