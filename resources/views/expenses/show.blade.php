@extends('layouts.app')
@section('title', 'Expense')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Expenses', 'url' => route('expenses.index')], ['label' => $expense->category?->name]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">{{ $expense->category?->name }} — {{ \App\Support\Money::format((int)$expense->amount_paise) }}</h1><p class="sos-page-subtitle">Status: {{ ucfirst($expense->status) }} · Requested by {{ $expense->requester?->name ?? '—' }}</p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="row g-3">
<div class="col-lg-6"><x-sos-card title="Expense">
<x-sos-table :headers="['Field', 'Value']">
<tr><td>Category</td><td>{{ $expense->category?->name }}</td></tr>
<tr><td>Vendor</td><td>{{ $expense->vendor_name ?? '—' }}</td></tr>
<tr><td>Bill no.</td><td>{{ $expense->bill_no ?? '—' }}</td></tr>
<tr><td>Bill date</td><td>{{ $expense->bill_date?->format('d M Y') ?? '—' }}</td></tr>
<tr><td>Amount</td><td>{{ \App\Support\Money::format((int)$expense->amount_paise) }}</td></tr>
<tr><td>Notes</td><td>{{ $expense->notes ?? '—' }}</td></tr>
<tr><td>Approved by</td><td>{{ $expense->approver?->name ?? '—' }}</td></tr>
<tr><td>Payment</td><td>{{ $expense->status === 'paid' ? ucfirst(str_replace('_', ' ', $expense->payment_method ?? '')).' on '.$expense->paid_at?->format('d M Y') : '—' }}</td></tr>
@if($expense->journalEntry)<tr><td>Journal entry</td><td><a href="{{ route('accounting.journals.show', $expense->journalEntry) }}">{{ $expense->journalEntry->entry_no }}</a></td></tr>@endif
</x-sos-table>
@if($expense->attachment_path)<div class="mt-3"><a href="{{ route('expenses.attachment.download', $expense) }}" class="sos-btn sos-btn-secondary">Download bill attachment</a></div>@endif
</x-sos-card></div>
<div class="col-lg-6"><x-sos-card title="Actions">
<div class="d-flex flex-wrap gap-2">
@if($expense->status === 'pending') @can('accounting.approve')
<form method="POST" action="{{ route('expenses.approve', $expense) }}">@csrf<button class="sos-btn sos-btn-primary" type="submit">Approve</button></form>
<form method="POST" action="{{ route('expenses.reject', $expense) }}">@csrf<button class="sos-btn sos-btn-secondary" type="submit">Reject</button></form>@endcan @endif
@if($expense->status === 'approved') @can('accounting.edit')
<form method="POST" action="{{ route('expenses.pay', $expense) }}" class="row g-2">@csrf
<div class="col-md-6"><select name="payment_method" class="sos-input" required><option value="cash">Cash</option><option value="bank_transfer">Bank transfer</option><option value="upi">UPI</option><option value="cheque">Cheque</option><option value="other">Other</option></select></div>
<div class="col-md-6"><button class="sos-btn sos-btn-primary" type="submit">Pay expense</button></div></form>@endcan @endif
</div>
<p class="text-muted mt-2">Approval requires someone other than the requester. Paying posts a balanced journal entry (Dr expense, Cr cash/bank).</p>
</x-sos-card></div>
</div>
@endsection
