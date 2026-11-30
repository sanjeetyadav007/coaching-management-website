@extends('layouts.app')
@section('title', 'Contracts — ' . ($employee->fullName()))
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'HR & Payroll', 'url' => route('hr.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Contracts — {{ $employee->fullName() }}</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Add contract">
@can('hr.create')<form method="POST" action="{{ route('hr.contracts.store', $employee) }}" enctype="multipart/form-data" class="row g-2">@csrf
<div class="col-md-3"><input name="contract_type" class="sos-input" placeholder="Contract type" required></div>
<div class="col-md-2"><input name="start_date" type="date" class="sos-input" required></div>
<div class="col-md-2"><input name="end_date" type="date" class="sos-input"></div>
<div class="col-md-2"><input name="salary_paise" type="number" min="0" class="sos-input" placeholder="Salary (paise)"></div>
<div class="col-md-2"><select name="status" class="sos-input"><option value="active">Active</option><option value="expired">Expired</option><option value="terminated">Terminated</option></select></div>
<div class="col-md-6"><input name="terms" class="sos-input" placeholder="Terms"></div>
<div class="col-md-4"><input name="document" type="file" class="sos-input"></div>
<div class="col-md-1"><x-sos-button type="submit" variant="primary">Save</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Contracts">
@if($contracts->isEmpty())<x-sos-empty-state icon="file-text" title="No contracts" description="Employment contracts and documents are stored here." />@else
<x-sos-table :headers="['Type', 'Start', 'End', 'Salary', 'Status']">
@foreach($contracts as $c)<tr><td>{{ $c->contract_type }}</td><td>{{ $c->start_date->format('d M Y') }}</td><td>{{ $c->end_date?->format('d M Y') ?? '—' }}</td><td>{{ \App\Support\Money::format((int)$c->salary_paise) }}</td><td>{{ ucfirst($c->status) }}</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$contracts" /></div>@endif</x-sos-card>
@endsection
