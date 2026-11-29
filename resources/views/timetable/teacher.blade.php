@extends('layouts.app')
@section('title', 'My Timetable')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'My Timetable']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">My Timetable</h1><p class="sos-page-subtitle">Your teaching timetable for the current session.</p></div><a href="{{ route('timetable.index') }}" class="sos-btn sos-btn-secondary">All timetables</a></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="My timetable — {{ $session?->name ?? 'No session' }}">
@if($entries->isEmpty())<x-sos-empty-state icon="calendar-days" title="No lessons assigned" description="You have no timetable entries in this session." />@else
<x-sos-table :headers="['Day', 'Period', 'Class', 'Subject', 'Room']">
@foreach($entries as $dow => $dayEntries)
@foreach($dayEntries as $e)<tr><td>{{ ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'][$dow - 1] ?? $dow }}</td><td>{{ $e->period?->name }} ({{ $e->period ? substr($e->period->start_time, 0, 5) : '' }})</td><td>{{ $e->section?->schoolClass?->name }} {{ $e->section?->name }}</td><td>{{ $e->subject?->name ?? '—' }}</td><td>{{ $e->classroom?->name ?? '—' }}</td></tr>@endforeach
@endforeach</x-sos-table>@endif</x-sos-card>
@endsection
