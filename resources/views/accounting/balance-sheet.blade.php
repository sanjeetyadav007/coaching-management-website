@extends('layouts.app')
@section('title', 'Balance Sheet')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Accounting', 'url' => route('accounting.dashboard')], ['label' => 'Balance Sheet']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Balance Sheet</h1><p class="sos-page-subtitle">@if($bs['balanced'])<span class="badge bg-success">Balanced</span> Assets equal liabilities + equity. @else <span class="badge bg-danger">OUT OF BALANCE</span> @endif</p></div></div>
<x-sos-card title="Balance sheet">
<form method="GET" class="row g-2 mb-3"><div class="col-md-3"><input name="to" type="date" class="sos-input" value="{{ $to }}"></div><div class="col-md-2"><x-sos-button type="submit" variant="secondary">As of date</x-sos-button></div></form>
<div class="row g-3">
<div class="col-md-6"><h5>Assets</h5>
<x-sos-table :headers="['Account', 'Amount']">@foreach($assetRows as $r)<tr><td>{{ $r['account']->code }} — {{ $r['account']->name }}</td><td>{{ \App\Support\Money::format((int)$r['balance_paise']) }}</td></tr>@endforeach
<tr><td><strong>Total assets</strong></td><td><strong>{{ \App\Support\Money::format((int)$bs['assets_paise']) }}</strong></td></tr></x-sos-table></div>
<div class="col-md-6"><h5>Liabilities &amp; equity</h5>
<x-sos-table :headers="['Account', 'Amount']">@foreach($liabilityRows as $r)<tr><td>{{ $r['account']->code }} — {{ $r['account']->name }}</td><td>{{ \App\Support\Money::format((int)$r['balance_paise']) }}</td></tr>@endforeach
@foreach($equityRows as $r)<tr><td>{{ $r['account']->code }} — {{ $r['account']->name }}</td><td>{{ \App\Support\Money::format((int)$r['balance_paise']) }}</td></tr>@endforeach
<tr><td>Current profit / (loss)</td><td>{{ \App\Support\Money::format((int)$bs['profit_paise']) }}</td></tr>
<tr><td><strong>Total liabilities + equity</strong></td><td><strong>{{ \App\Support\Money::format((int)$bs['liabilities_equity_paise']) }}</strong></td></tr></x-sos-table></div>
</div>
</x-sos-card>
@endsection
