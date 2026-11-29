@extends('layouts.app')
@section('title', 'Attendance Analytics')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Attendance Analytics']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Attendance Analytics</h1><p class="sos-page-subtitle">Present / absent %, late arrivals, class comparison and low-attendance alerts.</p></div><a href="{{ route('attendance.index') }}" class="sos-btn sos-btn-secondary">Mark attendance</a></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Monthly overview — {{ $month }} (low-attendance threshold {{ $threshold }}%)">
<form method="GET" class="row g-2 mb-3"><div class="col-md-3"><input type="month" name="month" value="{{ $month }}" class="sos-input" onchange="this.form.submit()"></div></form>
<x-sos-table :headers="['Class', 'Students', 'Days recorded', 'Present %', 'Absent', 'Late']">
@foreach($classRows as $row)<tr><td>{{ $row['class']->name }}</td><td>{{ $row['students'] }}</td><td>{{ $row['total'] }}</td><td>{{ $row['present_pct'] === null ? '—' : $row['present_pct'].'%' }}</td><td>{{ $row['absent'] }}</td><td>{{ $row['late'] }}</td></tr>@endforeach
</x-sos-table></x-sos-card>
<x-sos-card title="Students below {{ $threshold }}% attendance" class="mt-3">
@if(empty($below))<x-sos-empty-state icon="check-circle" title="No students below threshold" description="Every student with 5+ recorded days is at or above the threshold." />@else
<x-sos-table :headers="['Student', 'Class', 'Attendance', 'Absent', 'Late']">
@foreach($below as $b)<tr><td><a href="{{ route('attendance.student', $b['student']) }}">{{ $b['student']->fullName() }}</a></td><td>{{ $b['student']->schoolClass?->name ?? '—' }}</td><td>{{ $b['stats']['percentage'] }}%</td><td>{{ $b['stats']['absent'] }}</td><td>{{ $b['stats']['late'] }}</td></tr>@endforeach
</x-sos-table>@endif</x-sos-card>
@endsection
