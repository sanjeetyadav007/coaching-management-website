@extends('layouts.app')
@section('title', 'New Journal Entry')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Journal & Vouchers', 'url' => route('accounting.journals.index')], ['label' => 'New']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">New journal entry</h1><p class="sos-page-subtitle">Debits must equal credits — an unbalanced entry is rejected.</p></div></div>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Journal entry">
<form method="POST" action="{{ route('accounting.journals.store') }}">@csrf
<div class="row g-3 mb-3">
<div class="col-md-3"><label class="form-label">Date</label><input name="entry_date" type="date" class="sos-input" required value="{{ now()->format('Y-m-d') }}"></div>
<div class="col-md-3"><label class="form-label">Voucher type</label><select name="voucher_type" class="sos-input" required>@foreach(['journal','payment','receipt','expense','contra'] as $t)<option value="{{ $t }}">{{ ucfirst($t) }}</option>@endforeach</select></div>
<div class="col-md-6"><label class="form-label">Narration</label><input name="narration" class="sos-input" maxlength="500"></div>
</div>
<x-sos-table :headers="['Account', 'Debit (₹)', 'Credit (₹)']">
@for($i = 0; $i < 4; $i++)<tr>
<td><select name="lines[{{ $i }}][account_code]" class="sos-input"><option value="">Select account…</option>@foreach($accounts as $a)<option value="{{ $a->code }}">{{ $a->code }} — {{ $a->name }}</option>@endforeach</select></td>
<td><input name="lines[{{ $i }}][debit_rupees]" type="number" step="0.01" min="0" class="sos-input"></td>
<td><input name="lines[{{ $i }}][credit_rupees]" type="number" step="0.01" min="0" class="sos-input"></td></tr>@endfor
</x-sos-table>
<div class="mt-3"><x-sos-button type="submit" variant="primary">Post journal entry</x-sos-button></div></form></x-sos-card>
@endsection
