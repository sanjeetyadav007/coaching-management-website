<!DOCTYPE html><html><head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans, sans-serif;font-size:12px;color:#111}
h1{font-size:20px;margin:0} h2{font-size:14px;margin:4px 0}
.header{text-align:center;border-bottom:2px solid #111;padding-bottom:8px;margin-bottom:12px}
table{width:100%;border-collapse:collapse;margin:10px 0}
th,td{border:1px solid #999;padding:6px;text-align:left}
th{background:#eee}
</style></head><body>
<div class="header"><h1>{{ $item->run->school?->name ?? 'SCHOOL OS' }}</h1><h2>Payslip — {{ $item->run->month }}</h2></div>
<p><strong>Employee:</strong> {{ $item->employee?->fullName() }} ({{ $item->employee?->employee_id }})<br>
<strong>Structure:</strong> {{ $item->structure?->name ?? '—' }} &nbsp; <strong>Status:</strong> {{ ucfirst($item->status) }}</p>
<table><thead><tr><th>Component</th><th>Kind</th><th>Amount</th></tr></thead><tbody>
@foreach($item->breakdown ?? [] as $line)<tr><td>{{ $line['label'] }}</td><td>{{ ucfirst($line['kind']) }}</td><td>{{ \App\Support\Money::format((int)$line['amount_paise']) }}</td></tr>@endforeach
</tbody></table>
<p><strong>Basic:</strong> {{ \App\Support\Money::format((int)$item->basic_paise) }} &nbsp; <strong>Allowances:</strong> {{ \App\Support\Money::format((int)$item->allowances_paise) }} &nbsp; <strong>Bonus:</strong> {{ \App\Support\Money::format((int)$item->bonus_paise) }} &nbsp; <strong>Overtime:</strong> {{ \App\Support\Money::format((int)$item->overtime_paise) }}<br>
<strong>Leave deduction:</strong> {{ \App\Support\Money::format((int)$item->leave_deduction_paise) }} &nbsp; <strong>Tax (TDS):</strong> {{ \App\Support\Money::format((int)$item->tax_paise) }}<br>
<strong>Gross:</strong> {{ \App\Support\Money::format((int)$item->gross_paise) }} &nbsp; <strong>Total deductions:</strong> {{ \App\Support\Money::format((int)$item->deductions_paise) }} &nbsp; <strong>Net pay:</strong> {{ \App\Support\Money::format((int)$item->net_paise) }}</p>
</body></html>
