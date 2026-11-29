@extends('layouts.app')
@section('title', 'Fee Structures')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Fees & Finance', 'url' => route('fees.dashboard')], ['label' => 'Fee Structures']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Fee Structures</h1><p class="sos-page-subtitle">Class-wise, section-wise, student-specific and session-wise fees with monthly / quarterly / half-yearly / annual / custom plans.</p></div>@can('fees.create')<x-sos-button href="{{ route('fees.structures.create') }}" variant="primary" icon="plus">New structure</x-sos-button>@endcan</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Fee structures">
<form method="GET" class="row g-2 mb-3"><div class="col-md-3"><select name="fee_head_id" class="sos-input"><option value="">All fee heads</option>@foreach($heads as $h)<option value="{{ $h->id }}" {{ request('fee_head_id') == $h->id ? 'selected' : '' }}>{{ $h->name }}</option>@endforeach</select></div>
<div class="col-md-3"><select name="class_id" class="sos-input"><option value="">All classes</option>@foreach($classes as $c)<option value="{{ $c->id }}" {{ request('class_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach</select></div>
<div class="col-md-2"><x-sos-button type="submit" variant="secondary">Filter</x-sos-button></div></form>
@if($structures->isEmpty())<x-sos-empty-state icon="layers" title="No fee structures yet" description="Create a structure to drive monthly demand generation." />@else
<x-sos-table :headers="['Fee head', 'Applies to', 'Plan', 'Amount', 'Due day', 'Late fee', 'Active', '']">
@foreach($structures as $s)<tr>
<td>{{ $s->feeHead?->name ?? '—' }}</td>
<td>@if($s->student) {{ $s->student->fullName() }} (student) @elseif($s->section) {{ $s->schoolClass?->name }} {{ $s->section->name }} @elseif($s->schoolClass) {{ $s->schoolClass->name }} @else Whole school @endif</td>
<td>{{ ucfirst($s->plan) }}</td><td>{{ \App\Support\Money::format((int)$s->amount_paise) }}</td>
<td>{{ $s->due_day ?? '—' }}</td><td>{{ $s->late_fee_type === 'none' ? 'None' : ucfirst(str_replace('_', ' ', $s->late_fee_type)).($s->late_fee_type === 'percentage' ? ' '.$s->late_fee_percent.'%' : ' '.\App\Support\Money::format((int)$s->late_fee_amount_paise)) }}</td>
<td>{{ $s->is_active ? 'Yes' : 'No' }}</td>
<td class="text-end">@can('fees.edit')<a href="{{ route('fees.structures.edit', $s) }}" class="sos-btn sos-btn-secondary sos-btn-sm">Edit</a>@endcan
@can('fees.delete')<form method="POST" action="{{ route('fees.structures.destroy', $s) }}" class="d-inline" onsubmit="return confirm('Delete this structure? Demands already generated block deletion.')">@csrf @method('DELETE')<button class="sos-btn sos-btn-secondary sos-btn-sm" type="submit">Delete</button></form>@endcan</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$structures" /></div>@endif</x-sos-card>
@endsection
