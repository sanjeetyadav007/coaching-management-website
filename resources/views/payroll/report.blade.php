@extends('layouts.app')
@section('title', 'Monthly Payroll Report — ' . ($month))
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'HR & Payroll', 'url' => route('hr.index')], ['label' => 'Payroll', 'url' => route('payroll.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Monthly Payroll Report — {{ $month }}</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Report">
<form method="GET" class="row g-2 mb-3"><div class="col-md-3"><input name="month" type="month" class="sos-input" value="{{ $month }}"></div><div class="col-md-2"><x-sos-button type="submit" variant="secondary">View month</x-sos-button></div></form>
<p><strong>Total gross:</strong> {{ \App\Support\Money::format($totals['gross']) }} &nbsp; <strong>Total net:</strong> {{ \App\Support\Money::format($totals['net']) }} &nbsp; <strong>Total TDS:</strong> {{ \App\Support\Money::format($totals['tax']) }}</p>
@if($items->isEmpty())<x-sos-empty-state icon="wallet" title="No payroll for this month" description="Process a payroll run for this month first." />@else
<x-sos-table :headers="['Employee', 'Run', 'Gross', 'Deductions', 'Tax', 'Net', 'Status']">
@foreach($items as $i)<tr><td>{{ $i->employee?->fullName() ?? '—' }}</td><td>{{ $i->run?->month }}</td><td>{{ \App\Support\Money::format((int)$i->gross_paise) }}</td><td>{{ \App\Support\Money::format((int)$i->deductions_paise) }}</td><td>{{ \App\Support\Money::format((int)$i->tax_paise) }}</td><td>{{ \App\Support\Money::format((int)$i->net_paise) }}</td><td>{{ ucfirst($i->status) }}</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$items" /></div>@endif</x-sos-card>
@endsection
