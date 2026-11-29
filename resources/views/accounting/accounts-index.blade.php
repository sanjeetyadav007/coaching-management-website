@extends('layouts.app')
@section('title', 'Chart of Accounts')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Accounting', 'url' => route('accounting.dashboard')], ['label' => 'Chart of Accounts']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Chart of Accounts</h1><p class="sos-page-subtitle">Income, expense, cash and bank accounts for double-entry posting.</p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="row g-3">
<div class="col-lg-8"><x-sos-card title="Accounts">
<x-sos-table :headers="['Code', 'Name', 'Type', 'Cash/Bank', 'Opening', 'Active', '']">
@foreach($accounts as $a)<tr><td>{{ $a->code }}</td><td><a href="{{ route('accounting.ledger.account', $a) }}">{{ $a->name }}</a></td><td>{{ ucfirst($a->type) }}</td><td>{{ $a->is_cash ? 'Cash' : ($a->is_bank ? 'Bank' : '—') }}</td><td>{{ \App\Support\Money::format((int)$a->opening_balance_paise) }}</td><td>{{ $a->is_active ? 'Yes' : 'No' }}</td><td></td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$accounts" /></div></x-sos-card></div>
<div class="col-lg-4">@can('accounting.create')<x-sos-card title="Add account">
<form method="POST" action="{{ route('accounting.accounts.store') }}">@csrf
<div class="mb-2"><label class="form-label">Code</label><input name="code" class="sos-input" required maxlength="20" placeholder="e.g. 4006"></div>
<div class="mb-2"><label class="form-label">Name</label><input name="name" class="sos-input" required maxlength="100"></div>
<div class="mb-2"><label class="form-label">Type</label><select name="type" class="sos-input" required>@foreach(\App\Models\Account::TYPES as $t)<option value="{{ $t }}">{{ ucfirst($t) }}</option>@endforeach</select></div>
<div class="mb-2"><label class="form-label">Opening balance (₹)</label><input name="opening_balance_rupees" type="number" step="0.01" min="0" class="sos-input" value="0"></div>
<div class="mb-3 form-check"><input type="checkbox" name="is_cash" value="1" class="form-check-input" id="is-cash"><label class="form-check-label" for="is-cash">Cash account</label></div>
<div class="mb-3 form-check"><input type="checkbox" name="is_bank" value="1" class="form-check-input" id="is-bank"><label class="form-check-label" for="is-bank">Bank account</label></div>
<x-sos-button type="submit" variant="primary">Add account</x-sos-button></form></x-sos-card>@endcan</div>
</div>
@endsection
