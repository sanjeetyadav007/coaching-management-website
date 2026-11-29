@extends('layouts.app')
@section('title', 'Rollover Details')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Rollover Details']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Rollover Details</h1><p class="sos-page-subtitle">Promotion run summary and preserved history.</p></div><a href="{{ route('rollover.index') }}" class="sos-btn sos-btn-secondary">All runs</a></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="{{ $run->fromSession?->name }} → {{ $run->toSession?->name }}">
<div class="row g-3"><div class="col-md-3"><div class="text-muted small">Promoted</div><div class="h3 mb-0">{{ $run->students_promoted }}</div></div>
<div class="col-md-3"><div class="text-muted small">Retained</div><div class="h3 mb-0">{{ $run->students_retained }}</div></div>
<div class="col-md-3"><div class="text-muted small">Skipped</div><div class="h3 mb-0">{{ $run->students_skipped }}</div></div>
<div class="col-md-3"><div class="text-muted small">Run on</div><div>{{ $run->created_at->format('d M Y H:i') }}</div></div></div></x-sos-card>
<x-sos-card title="Preserved history (source session)" class="mt-3">
@if($histories->isEmpty())<p class="text-muted">No history rows for this run.</p>@else
<x-sos-table :headers="['Student', 'Class (then)', 'Result', 'Attendance %']">
@foreach($histories as $h)<tr><td>{{ $h->student?->fullName() }}</td><td>{{ $h->schoolClass?->name ?? '—' }}</td><td>{{ ucfirst($h->result) }}</td><td>{{ $h->attendance_percentage === null ? '—' : $h->attendance_percentage.'%' }}</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$histories" /></div>@endif</x-sos-card>
@endsection
