<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Receipt {{ $payment->receipt_no }}</title>
<style>
body { font-family: DejaVu Sans, sans-serif; color: #1a1a1a; font-size: 13px; }
.header { border-bottom: 2px solid #1a3a5c; padding-bottom: 10px; margin-bottom: 16px; }
.school { font-size: 20px; font-weight: bold; color: #1a3a5c; }
.title { font-size: 16px; font-weight: bold; margin: 12px 0 4px; }
table { width: 100%; border-collapse: collapse; margin: 10px 0; }
th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; }
th { background: #f0f2f5; }
.total { font-weight: bold; }
.void { color: #b00020; font-weight: bold; font-size: 18px; border: 2px solid #b00020; padding: 4px 10px; display: inline-block; }
.muted { color: #666; font-size: 11px; }
</style></head><body>
<div class="header">
<div class="school">{{ $payment->school?->name ?? 'SCHOOL OS' }}</div>
<div class="muted">{{ $payment->school?->address ?? '' }} @if($payment->school?->phone) · {{ $payment->school->phone }} @endif</div>
</div>
<div class="title">Fee Receipt — {{ $payment->receipt_no }}</div>
@if($payment->status === 'cancelled')<div class="void">VOID — CANCELLED RECEIPT</div>@endif
<p>Received from <strong>{{ $payment->student?->fullName() }}</strong> (Admission No: {{ $payment->student?->admission_no }}, Class: {{ $payment->student?->schoolClass?->name }} {{ $payment->student?->section?->name }})<br>
Date: {{ $payment->paid_at?->format('d M Y') }} · Method: {{ ucfirst(str_replace('_', ' ', $payment->method)) }} @if($payment->reference_no) · Ref: {{ $payment->reference_no }} @endif @if($payment->cheque_no) · Cheque: {{ $payment->cheque_no }} @endif</p>
<table><thead><tr><th>Fee head</th><th>Period</th><th>Amount</th></tr></thead><tbody>
@if($payment->allocations->isEmpty())
<tr><td>Advance payment</td><td>—</td><td>{{ \App\Support\Money::format((int)$payment->amount_paise) }}</td></tr>
@else
@foreach($payment->allocations as $a)<tr><td>{{ $a->feeDemand?->fee_head }}</td><td>{{ $a->feeDemand?->billing_period }}</td><td>{{ \App\Support\Money::format((int)$a->amount_paise) }}</td></tr>@endforeach
@endif
<tr class="total"><td colspan="2">Total received</td><td>{{ \App\Support\Money::format((int)$payment->amount_paise) }}</td></tr>
</tbody></table>
<p class="muted">This is a computer-generated receipt. Receipt numbers are unique and never reused; a cancelled payment keeps its receipt marked VOID.</p>
</body></html>
