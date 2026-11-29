@extends('layouts.app')
@section('title', 'Journal & Vouchers')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Accounting', 'url' => route('accounting.dashboard')], ['label' => 'Journal & Vouchers']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Journal &amp; Vouchers</h1><p class="sos-page-subtitle">Payment, receipt, expense and journal vouchers — every entry is balanced.</p></div>@can('accounting.create')<x-sos-button href="{{ route('accounting.journals.create') }}" variant="primary" icon="plus">New journal entry</x-sos-button>@endcan</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Entries">
<form method="GET" class="row g-2 mb-3"><div class="col-md-3"><select name="voucher_type" class="sos-input"><option value="">All voucher types</option>@foreach(['journal','payment','receipt','expense','contra'] as $t)<option value="{{ $t }}" {{ request('voucher_type') === $t ? 'selected' : '' }}>{{ ucfirst($t) }}</option>@endforeach</select></div>
<div class="col-md-2"><input name="from" type="date" class="sos-input" value="{{ request('from') }}"></div>
<div class="col-md-2"><input name="to" type="date" class="sos-input" value="{{ request('to') }}"></div>
<div class="col-md-2"><x-sos-button type="submit" variant="secondary">Filter</x-sos-button></div></form>
@if($entries->isEmpty())<x-sos-empty-state icon="book-open" title="No journal entries yet" description="Fee payments and expense payments post balanced entries automatically." />@else
<x-sos-table :headers="['Entry', 'Type', 'Date', 'Narration', 'Debit', 'Credit', 'Balanced']">
@foreach($entries as $e)<tr><td><a href="{{ route('accounting.journals.show', $e) }}">{{ $e->entry_no }}</a></td><td>{{ ucfirst($e->voucher_type) }}</td><td>{{ $e->entry_date->format('d M Y') }}</td><td>{{ $e->narration ?? '—' }}</td>
<td>{{ \App\Support\Money::format($e->totalDebitPaise()) }}</td><td>{{ \App\Support\Money::format($e->totalCreditPaise()) }}</td><td>{{ $e->isBalanced() ? 'Yes' : 'NO' }}</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$entries" /></div>@endif</x-sos-card>
@endsection
