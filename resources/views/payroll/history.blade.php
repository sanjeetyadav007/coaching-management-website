@extends('layouts.app')
@section('title', 'Salary History — ' . ($employee->fullName()))
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Payroll', 'url' => route('payroll.index')], ['label' => 'History']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Salary History — {{ $employee->fullName() }}</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Salary history">
@if($items->isEmpty())<x-sos-empty-state icon="wallet" title="No payslips yet" description="Payslips appear here once payroll runs are processed." />@else
<x-sos-table :headers="['Month', 'Gross', 'Deductions', 'Net', 'Status', '']">
@foreach($items as $i)<tr><td>{{ $i->run?->month ?? '—' }}</td><td>{{ \App\Support\Money::format((int)$i->gross_paise) }}</td><td>{{ \App\Support\Money::format((int)$i->deductions_paise) }}</td><td>{{ \App\Support\Money::format((int)$i->net_paise) }}</td><td>{{ ucfirst($i->status) }}</td>
<td class="text-end"><a href="{{ route('payroll.payslip', $i) }}" class="sos-btn sos-btn-secondary sos-btn-sm">Payslip</a></td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$items" /></div>@endif</x-sos-card>
@endsection
