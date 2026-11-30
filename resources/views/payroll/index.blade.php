@extends('layouts.app')
@section('title', 'Payroll Runs')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'HR & Payroll', 'url' => route('hr.index')], ['label' => 'Payroll', 'url' => route('payroll.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Payroll Runs</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="New payroll run">
@can('payroll.create')<form method="POST" action="{{ route('payroll.runs.store') }}" class="row g-2">@csrf
<div class="col-md-3"><input name="month" type="month" class="sos-input" value="{{ now()->format('Y-m') }}" required></div>
<div class="col-md-6"><input name="notes" class="sos-input" placeholder="Notes"></div>
<div class="col-md-3"><x-sos-button type="submit" variant="primary">Create run</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Runs">
@if($runs->isEmpty())<x-sos-empty-state icon="wallet" title="No payroll runs" description="Create a run for a month, process it to compute salaries, then approve and mark paid." />@else
<x-sos-table :headers="['Month', 'Status', 'Employees', 'Gross', 'Net', '']">
@foreach($runs as $r)<tr><td>{{ $r->month }}</td><td>{{ ucfirst($r->status) }}</td><td>{{ $r->items()->count() }}</td><td>{{ \App\Support\Money::format((int)$r->items()->sum('gross_paise')) }}</td><td>{{ \App\Support\Money::format((int)$r->items()->sum('net_paise')) }}</td>
<td class="text-end"><a href="{{ route('payroll.runs.show', $r) }}" class="sos-btn sos-btn-secondary sos-btn-sm">Open</a></td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$runs" /></div>@endif</x-sos-card>
@endsection
