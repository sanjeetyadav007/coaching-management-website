@extends('layouts.app')
@section('title', 'Student Attendance')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Student Attendance']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Student Attendance</h1><p class="sos-page-subtitle">Attendance history and percentage for one student.</p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="{{ $student->fullName() }} — {{ $session?->name ?? '' }}">
<div class="row g-3 mb-3">
<div class="col-md-3"><div class="text-muted small">Attendance</div><div class="h3 mb-0">{{ $stats['percentage'] === null ? '—' : $stats['percentage'].'%' }}</div></div>
<div class="col-md-3"><div class="text-muted small">Days recorded</div><div class="h3 mb-0">{{ $stats['total'] }}</div></div>
<div class="col-md-3"><div class="text-muted small">Absent</div><div class="h3 mb-0">{{ $stats['absent'] }}</div></div>
<div class="col-md-3"><div class="text-muted small">Late</div><div class="h3 mb-0">{{ $stats['late'] }}</div></div></div>
<form method="GET" class="row g-2 mb-3"><div class="col-md-3"><input type="date" name="from" value="{{ request('from') }}" class="sos-input"></div>
<div class="col-md-3"><input type="date" name="to" value="{{ request('to') }}" class="sos-input"></div>
<div class="col-md-2"><x-sos-button type="submit" variant="secondary">Filter</x-sos-button></div></form>
@if($records->isEmpty())<x-sos-empty-state icon="calendar-check" title="No attendance records" description="No records in this session / range yet." />@else
<x-sos-table :headers="['Date', 'Status', 'Method', 'Arrival', 'Departure']">
@foreach($records as $r)<tr><td>{{ $r->date->format('d M Y') }}</td><td>{{ ucfirst(str_replace('_', ' ', $r->status)) }}</td><td>{{ $r->method }}</td><td>{{ $r->arrival_time ? substr($r->arrival_time, 0, 5) : '—' }}</td><td>{{ $r->departure_time ? substr($r->departure_time, 0, 5) : '—' }}</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$records" /></div>@endif</x-sos-card>
@endsection
