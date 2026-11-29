@extends('layouts.app')
@section('title', 'Fee Reports')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Fees & Finance', 'url' => route('fees.dashboard')], ['label' => 'Reports']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Financial Reports</h1><p class="sos-page-subtitle">Collection, outstanding, defaulter, concession, refund, payment-method, late-fee and advance reports — with session, month, class, section and date filters.</p></div></div>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Report">
<form method="GET" class="row g-2 mb-3">
<div class="col-md-2"><select name="type" class="sos-input" onchange="this.form.submit()">
@foreach(['collection' => 'Daily / monthly collection', 'outstanding' => 'Outstanding fees', 'defaulter' => 'Defaulter report', 'head' => 'Fee-head-wise', 'class' => 'Class-wise', 'concession' => 'Concession report', 'refund' => 'Refund report', 'late-fee' => 'Late fee report', 'advance' => 'Advance payments'] as $k => $label)<option value="{{ $k }}" {{ $type === $k ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
<div class="col-md-2"><select name="academic_session_id" class="sos-input"><option value="">All sessions</option>@foreach($sessions as $s)<option value="{{ $s->id }}" {{ ($filters['academic_session_id'] ?? '') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach</select></div>
<div class="col-md-2"><select name="class_id" class="sos-input"><option value="">All classes</option>@foreach($classes as $c)<option value="{{ $c->id }}" {{ ($filters['class_id'] ?? '') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach</select></div>
<div class="col-md-2"><input name="month" type="month" class="sos-input" value="{{ $filters['month'] ?? '' }}"></div>
<div class="col-md-2"><input name="from" type="date" class="sos-input" value="{{ $filters['from'] ?? '' }}"></div>
<div class="col-md-2"><input name="to" type="date" class="sos-input" value="{{ $filters['to'] ?? '' }}"></div>
<div class="col-md-12 d-flex gap-2"><x-sos-button type="submit" variant="secondary">Filter</x-sos-button>
@can('fees.export')
<a class="sos-btn sos-btn-secondary" href="{{ route('fees.reports.index', array_merge(request()->query(), ['format' => 'csv'])) }}">Export CSV</a>
<a class="sos-btn sos-btn-secondary" href="{{ route('fees.reports.index', array_merge(request()->query(), ['format' => 'xlsx'])) }}">Export Excel</a>
<a class="sos-btn sos-btn-secondary" href="{{ route('fees.reports.index', array_merge(request()->query(), ['format' => 'pdf'])) }}">Export PDF</a>
@endcan</div></form>

@if($type === 'collection')
<p><strong>Total collected:</strong> {{ \App\Support\Money::format((int)$data['total_paise']) }}</p>
<h5>By payment method</h5>
<x-sos-table :headers="['Method', 'Payments', 'Amount']">@foreach($data['by_method'] as $m)<tr><td>{{ ucfirst(str_replace('_', ' ', $m->method)) }}</td><td>{{ $m->n }}</td><td>{{ \App\Support\Money::format((int)$m->total_paise) }}</td></tr>@endforeach</x-sos-table>
<h5 class="mt-3">Payments</h5>
@if($data['rows']->isEmpty())<x-sos-empty-state icon="wallet" title="No collections in this range" description="Adjust the filters or record a payment." />@else
<x-sos-table :headers="['Date', 'Receipt', 'Student', 'Method', 'Amount', 'Status']">
@foreach($data['rows'] as $p)<tr><td>{{ $p->paid_at?->format('d M Y') }}</td><td><a href="{{ route('fees.payments.show', $p) }}">{{ $p->receipt_no }}</a></td><td>{{ $p->student?->fullName() ?? '—' }}</td><td>{{ ucfirst(str_replace('_', ' ', $p->method)) }}</td><td>{{ \App\Support\Money::format((int)$p->amount_paise) }}</td><td>{{ ucfirst($p->status) }}</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$data['rows']" /></div>@endif
@elseif($type === 'outstanding' || $type === 'defaulter')
<p><strong>{{ $type === 'defaulter' ? 'Total overdue' : 'Total outstanding' }}:</strong> {{ \App\Support\Money::format((int)($data['total_outstanding_paise'] ?? $data['total_overdue_paise'] ?? 0)) }} · {{ $data['students_count'] }} student(s)</p>
@if($data['rows']->isEmpty())<x-sos-empty-state icon="check-circle" title="Nothing outstanding" description="No student owes fees under these filters." />@else
<x-sos-table :headers="['Student', 'Admission No', 'Demanded', 'Paid', 'Outstanding', 'Overdue']">
@foreach($data['rows'] as $r)<tr><td><a href="{{ route('fees.ledger', $r['student']) }}">{{ $r['student']->fullName() }}</a></td><td>{{ $r['student']->admission_no }}</td><td>{{ \App\Support\Money::format((int)$r['demanded_paise']) }}</td><td>{{ \App\Support\Money::format((int)$r['paid_paise']) }}</td><td>{{ \App\Support\Money::format((int)$r['outstanding_paise']) }}</td><td>{{ \App\Support\Money::format((int)$r['overdue_paise']) }}</td></tr>@endforeach
</x-sos-table>@endif
@elseif($type === 'head' || $type === 'class')
<p><strong>Total collected:</strong> {{ \App\Support\Money::format((int)$data['total_paise']) }}</p>
<x-sos-table :headers="[$type === 'head' ? 'Fee head' : 'Class', 'Payments', 'Collected']">
@foreach($data['rows'] as $r)<tr><td>{{ $type === 'head' ? $r->head : $r->class_name }}</td><td>{{ $r->payments }}</td><td>{{ \App\Support\Money::format((int)$r->total_paise) }}</td></tr>@endforeach
</x-sos-table>
@elseif($type === 'concession')
@if($data['rows']->isEmpty())<x-sos-empty-state icon="percent" title="No concessions" description="No concessions match these filters." />@else
<x-sos-table :headers="['Student', 'Type', 'Value', 'Status', 'Requested']">
@foreach($data['rows'] as $c)<tr><td>{{ $c->student?->fullName() ?? '—' }}</td><td>{{ ucfirst($c->type) }}</td><td>{{ $c->type === 'percentage' ? $c->percent.'%' : \App\Support\Money::format((int)$c->amount_paise) }}</td><td>{{ ucfirst($c->status) }}</td><td>{{ $c->created_at->format('d M Y') }}</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$data['rows']" /></div>@endif
@elseif($type === 'refund')
@if($data['rows']->isEmpty())<x-sos-empty-state icon="rotate-ccw" title="No refunds" description="No refunds match these filters." />@else
<x-sos-table :headers="['Student', 'Receipt', 'Amount', 'Status', 'Requested']">
@foreach($data['rows'] as $r)<tr><td>{{ $r->student?->fullName() ?? '—' }}</td><td>{{ $r->payment?->receipt_no ?? '—' }}</td><td>{{ \App\Support\Money::format((int)$r->amount_paise) }}</td><td>{{ ucfirst($r->status) }}</td><td>{{ $r->created_at->format('d M Y') }}</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$data['rows']" /></div>@endif
@elseif($type === 'late-fee')
<p><strong>Total late fees:</strong> {{ \App\Support\Money::format((int)$data['total_paise']) }}</p>
@if($data['rows']->isEmpty())<x-sos-empty-state icon="alert-circle" title="No late fees" description="No demands carry a late fee under these filters." />@else
<x-sos-table :headers="['Student', 'Fee head', 'Period', 'Due date', 'Late fee']">
@foreach($data['rows'] as $d)<tr><td>{{ $d->student?->fullName() ?? '—' }}</td><td>{{ $d->fee_head }}</td><td>{{ $d->billing_period }}</td><td>{{ $d->due_date?->format('d M Y') }}</td><td>{{ \App\Support\Money::format((int)$d->late_fee_paise) }}</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$data['rows']" /></div>@endif
@elseif($type === 'advance')
<p><strong>Total unapplied advance:</strong> {{ \App\Support\Money::format((int)$data['total_paise']) }}</p>
@if($data['rows']->isEmpty())<x-sos-empty-state icon="wallet" title="No advance payments" description="Advance payments are amounts paid beyond the allocated demands." />@else
<x-sos-table :headers="['Student', 'Receipt', 'Paid on', 'Unapplied advance']">
@foreach($data['rows'] as $p)<tr><td>{{ $p->student?->fullName() ?? '—' }}</td><td><a href="{{ route('fees.payments.show', $p) }}">{{ $p->receipt_no }}</a></td><td>{{ $p->paid_at?->format('d M Y') }}</td><td>{{ \App\Support\Money::format((int)$p->unapplied_paise) }}</td></tr>@endforeach
</x-sos-table>@endif
@endif
</x-sos-card>
@endsection
