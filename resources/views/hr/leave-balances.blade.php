@extends('layouts.app')
@section('title', 'Leave Balances — ' . ($employee->fullName()))
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'HR & Payroll', 'url' => route('hr.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Leave Balances — {{ $employee->fullName() }}</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Balances for {{ $year }}">
<x-sos-table :headers="['Leave type', 'Allocated days', 'Used days', 'Remaining']">
@foreach($balances as $b)<tr><td>{{ $b->leaveType?->name ?? '—' }}</td><td>{{ $b->allocated_days }}</td><td>{{ $b->used_days }}</td><td>{{ max(0, $b->allocated_days - $b->used_days) }}</td></tr>@endforeach
</x-sos-table></x-sos-card>
@endsection
