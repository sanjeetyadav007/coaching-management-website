@extends('layouts.app')
@section('title', 'Payslip — ' . ($item->employee?->fullName()) . ' (' . ($item->run->month) . ')')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Payroll', 'url' => route('payroll.index')], ['label' => 'Payslip']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Payslip — {{ $item->employee?->fullName() }} ({{ $item->run->month }})</h1><p class="sos-page-subtitle"></p></div><a href="{{ route('payroll.payslip.pdf', $item) }}" class="sos-btn sos-btn-primary">Download PDF</a></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Payslip — {{ $item->run->month }}">
<p><strong>Employee:</strong> {{ $item->employee?->fullName() }} ({{ $item->employee?->employee_id }}) &nbsp; <strong>Structure:</strong> {{ $item->structure?->name ?? '—' }} &nbsp; <strong>Status:</strong> {{ ucfirst($item->status) }}</p>
<x-sos-table :headers="['Component', 'Kind', 'Amount']">
@foreach($item->breakdown ?? [] as $line)<tr><td>{{ $line['label'] }}</td><td>{{ ucfirst($line['kind']) }}</td><td>{{ \App\Support\Money::format((int)$line['amount_paise']) }}</td></tr>@endforeach
</x-sos-table>
<p class="mt-3"><strong>Basic:</strong> {{ \App\Support\Money::format((int)$item->basic_paise) }} &nbsp; <strong>Allowances:</strong> {{ \App\Support\Money::format((int)$item->allowances_paise) }} &nbsp; <strong>Bonus:</strong> {{ \App\Support\Money::format((int)$item->bonus_paise) }} &nbsp; <strong>Overtime:</strong> {{ \App\Support\Money::format((int)$item->overtime_paise) }}<br>
<strong>Leave deduction:</strong> {{ \App\Support\Money::format((int)$item->leave_deduction_paise) }} &nbsp; <strong>Tax (TDS):</strong> {{ \App\Support\Money::format((int)$item->tax_paise) }}<br>
<strong>Gross:</strong> {{ \App\Support\Money::format((int)$item->gross_paise) }} &nbsp; <strong>Total deductions:</strong> {{ \App\Support\Money::format((int)$item->deductions_paise) }} &nbsp; <strong>Net pay:</strong> {{ \App\Support\Money::format((int)$item->net_paise) }}</p></x-sos-card>
@endsection
