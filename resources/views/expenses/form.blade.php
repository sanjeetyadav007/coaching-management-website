@extends('layouts.app')
@section('title', 'Record Expense')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Expenses', 'url' => route('expenses.index')], ['label' => 'Record expense']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Record expense</h1><p class="sos-page-subtitle">Bills and invoices with an approval step before payment.</p></div></div>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Expense">
<form method="POST" action="{{ route('expenses.store') }}" enctype="multipart/form-data">@csrf
<div class="row g-3">
<div class="col-md-4"><label class="form-label">Category</label><select name="expense_category_id" class="sos-input" required><option value="">Select…</option>@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">Vendor</label><input name="vendor_name" class="sos-input" maxlength="150"></div>
<div class="col-md-4"><label class="form-label">Amount (₹)</label><input name="amount_rupees" type="number" step="0.01" min="0.01" class="sos-input" required></div>
<div class="col-md-4"><label class="form-label">Bill / invoice no.</label><input name="bill_no" class="sos-input" maxlength="80"></div>
<div class="col-md-4"><label class="form-label">Bill date</label><input name="bill_date" type="date" class="sos-input"></div>
<div class="col-md-4"><label class="form-label">Bill attachment (pdf/doc/xls/jpg/png, max 5 MB)</label><input name="attachment" type="file" class="sos-input"></div>
<div class="col-md-12"><label class="form-label">Notes</label><input name="notes" class="sos-input" maxlength="1000"></div>
</div>
<div class="mt-3"><x-sos-button type="submit" variant="primary">Record expense</x-sos-button></div></form></x-sos-card>
@endsection
