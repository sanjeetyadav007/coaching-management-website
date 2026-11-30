@extends('layouts.app')
@section('title', 'Payroll — ' . ($run->month))
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Payroll', 'url' => route('payroll.index')], ['label' => $run->month]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Payroll — {{ $run->month }}</h1><p class="sos-page-subtitle"></p></div>@can('payroll.create')@if($run->status === 'draft')<form method="POST" action="{{ route('payroll.runs.process', $run) }}" class="d-inline">@csrf<button class="sos-btn sos-btn-primary" type="submit">Process run</button></form>@endif @endcan
@can('payroll.approve')@if($run->status === 'draft' && $totals['count'] > 0)<form method="POST" action="{{ route('payroll.runs.approve', $run) }}" class="d-inline" onsubmit="return confirm('Approve this payroll run? The processor cannot approve their own run.')">@csrf<button class="sos-btn sos-btn-primary" type="submit">Approve</button></form>@endif
@if($run->status === 'approved')<form method="POST" action="{{ route('payroll.runs.mark-paid', $run) }}" class="d-inline">@csrf<button class="sos-btn sos-btn-primary" type="submit">Mark paid</button></form>@endif @endcan</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Run summary">
<p><strong>Status:</strong> {{ ucfirst($run->status) }} &nbsp; <strong>Employees:</strong> {{ $totals['count'] }} &nbsp; <strong>Total gross:</strong> {{ \App\Support\Money::format($totals['gross']) }} &nbsp; <strong>Total net:</strong> {{ \App\Support\Money::format($totals['net']) }} &nbsp; <strong>Total deductions:</strong> {{ \App\Support\Money::format($totals['deductions']) }}</p>
<p class="text-muted">Payroll maths is traceable: every payslip lists each allowance, deduction and statutory line with its inputs.</p></x-sos-card>
<x-sos-card title="Payslips">
@if($items->isEmpty())<x-sos-empty-state icon="wallet" title="No payslips yet" description="Process the run to compute one payslip per employee with an active salary structure." />@else
<x-sos-table :headers="['Employee', 'Basic', 'Allowances', 'Gross', 'Deductions', 'Net', 'Status', '']">
@foreach($items as $i)<tr><td>{{ $i->employee?->fullName() ?? '—' }}</td><td>{{ \App\Support\Money::format((int)$i->basic_paise) }}</td><td>{{ \App\Support\Money::format((int)$i->allowances_paise) }}</td><td>{{ \App\Support\Money::format((int)$i->gross_paise) }}</td><td>{{ \App\Support\Money::format((int)$i->deductions_paise) }}</td><td>{{ \App\Support\Money::format((int)$i->net_paise) }}</td><td>{{ ucfirst($i->status) }}</td>
<td class="text-end"><a href="{{ route('payroll.payslip', $i) }}" class="sos-btn sos-btn-secondary sos-btn-sm">Payslip</a></td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$items" /></div>@endif</x-sos-card>
@endsection
