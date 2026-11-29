@extends('layouts.app')
@section('title', 'Expenses')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Accounting', 'url' => route('accounting.dashboard')], ['label' => 'Expenses']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Expenses</h1><p class="sos-page-subtitle">Vendor bills, approval workflow and payment status — paid expenses post to accounting automatically.</p></div>@can('accounting.create')<x-sos-button href="{{ route('expenses.create') }}" variant="primary" icon="plus">Record expense</x-sos-button>@endcan</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Expenses">
<form method="GET" class="row g-2 mb-3">
<div class="col-md-3"><select name="status" class="sos-input"><option value="">All statuses</option>@foreach(['pending','approved','rejected','paid'] as $st)<option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>@endforeach</select></div>
<div class="col-md-3"><select name="expense_category_id" class="sos-input"><option value="">All categories</option>@foreach($categories as $c)<option value="{{ $c->id }}" {{ request('expense_category_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach</select></div>
<div class="col-md-2"><x-sos-button type="submit" variant="secondary">Filter</x-sos-button></div></form>
@if($expenses->isEmpty())<x-sos-empty-state icon="receipt" title="No expenses yet" description="Record vendor bills and school expenses here." />@else
<x-sos-table :headers="['Category', 'Vendor', 'Bill', 'Amount', 'Status', 'Requested by', '']">
@foreach($expenses as $e)<tr>
<td>{{ $e->category?->name }}</td><td>{{ $e->vendor_name ?? '—' }}</td><td>{{ $e->bill_no ?? '—' }} @if($e->bill_date)({{ $e->bill_date->format('d M Y') }})@endif</td>
<td>{{ \App\Support\Money::format((int)$e->amount_paise) }}</td><td>{{ ucfirst($e->status) }}</td><td>{{ $e->requester?->name ?? '—' }}</td>
<td class="text-end"><a href="{{ route('expenses.show', $e) }}" class="sos-btn sos-btn-secondary sos-btn-sm">View</a></td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$expenses" /></div>@endif</x-sos-card>
@endsection
