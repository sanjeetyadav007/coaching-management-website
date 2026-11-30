@extends('layouts.app')
@section('title', 'Salary Structures')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'HR & Payroll', 'url' => route('hr.index')], ['label' => 'Payroll', 'url' => route('payroll.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Salary Structures</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="New salary structure">
@can('payroll.create')<form method="POST" action="{{ route('payroll.structures.store') }}" class="row g-2">@csrf
<div class="col-md-4"><input name="name" class="sos-input" placeholder="Structure name" required></div>
<div class="col-md-3"><select name="employee_id" class="sos-input"><option value="">All employees (default)</option>@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->fullName() }}</option>@endforeach</select></div>
<div class="col-md-3"><input name="basic_paise" type="number" min="0" class="sos-input" placeholder="Basic salary (paise)" required></div>
<div class="col-md-2"><x-sos-button type="submit" variant="primary">Create</x-sos-button></div></form>@endcan</x-sos-card>
@foreach($structures as $s)<x-sos-card title="{{ $s->name }} — basic {{ \App\Support\Money::format((int)$s->basic_paise) }}{{ $s->employee ? ' ('.$s->employee->fullName().')' : ' (default)' }}">
<x-sos-table :headers="['Component', 'Kind', 'Calculation', 'Amount']">
@foreach($s->components as $c)<tr><td>{{ $c->name }}</td><td>{{ ucfirst($c->kind) }}</td><td>{{ $c->calculation_type === 'fixed' ? 'Fixed' : $c->percent.'% of basic' }}</td><td>{{ $c->calculation_type === 'fixed' ? \App\Support\Money::format((int)$c->amount_paise) : $c->percent.'%' }}</td></tr>@endforeach
</x-sos-table>
@can('payroll.create')<form method="POST" action="{{ route('payroll.components.store', $s) }}" class="row g-2 mt-2">@csrf
<div class="col-md-3"><select name="kind" class="sos-input"><option value="allowance">Allowance</option><option value="deduction">Deduction</option></select></div>
<div class="col-md-3"><input name="name" class="sos-input" placeholder="Component name" required></div>
<div class="col-md-2"><select name="calculation_type" class="sos-input"><option value="fixed">Fixed</option><option value="percentage_of_basic">% of basic</option></select></div>
<div class="col-md-2"><input name="amount_paise" type="number" min="0" class="sos-input" placeholder="Amount (paise)"></div>
<div class="col-md-1"><input name="percent" type="number" step="0.01" min="0" max="100" class="sos-input" placeholder="%"></div>
<div class="col-md-1"><x-sos-button type="submit" variant="secondary">Add</x-sos-button></div></form>@endcan</x-sos-card>@endforeach
@if($structures->isEmpty())<x-sos-empty-state icon="wallet" title="No salary structures" description="Create a structure with a basic salary, then add allowances and deductions." />@endif
<div class="mt-3"><x-sos-pagination :paginator="$structures" /></div>
@endsection
