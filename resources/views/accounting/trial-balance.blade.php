@extends('layouts.app')
@section('title', 'Trial Balance')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Accounting', 'url' => route('accounting.dashboard')], ['label' => 'Trial Balance']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Trial Balance</h1><p class="sos-page-subtitle">@if($trial['balanced'])<span class="badge bg-success">Balanced</span> Total debits equal total credits. @else <span class="badge bg-danger">OUT OF BALANCE</span> @endif</p></div></div>
<x-sos-card title="Trial balance">
<form method="GET" class="row g-2 mb-3"><div class="col-md-3"><input name="from" type="date" class="sos-input" value="{{ $from }}"></div><div class="col-md-3"><input name="to" type="date" class="sos-input" value="{{ $to }}"></div><div class="col-md-2"><x-sos-button type="submit" variant="secondary">Filter</x-sos-button></div></form>
<x-sos-table :headers="['Account', 'Type', 'Debit', 'Credit']">
@foreach($trial['rows'] as $r)<tr><td>{{ $r['account']->code }} — {{ $r['account']->name }}</td><td>{{ ucfirst($r['account']->type) }}</td><td>{{ \App\Support\Money::format((int)$r['debit_paise']) }}</td><td>{{ \App\Support\Money::format((int)$r['credit_paise']) }}</td></tr>@endforeach
<tr><td colspan="2"><strong>Total</strong></td><td><strong>{{ \App\Support\Money::format((int)$trial['total_debit_paise']) }}</strong></td><td><strong>{{ \App\Support\Money::format((int)$trial['total_credit_paise']) }}</strong></td></tr>
</x-sos-table></x-sos-card>
@endsection
