@extends('layouts.app')
@section('title', $title)
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => $title]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">{{ $title }}</h1><p class="sos-page-subtitle">{{ $isTeacherList ? 'Teaching staff with qualifications, assigned subjects and classes.' : 'All staff — departments, designations, employment status and contract details.' }}</p></div>
@if($isTeacherList)@can('teachers.create')<x-sos-button href="{{ route('teachers.create') }}" variant="primary" icon="user-plus">New teacher</x-sos-button>@endcan
@else @can('employees.create')<x-sos-button href="{{ route('employees.create') }}" variant="primary" icon="user-plus">New employee</x-sos-button>@endcan @endif</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<x-sos-card title="{{ $title }}">
<form method="GET" class="row g-2 mb-3">
    <div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="sos-input" placeholder="Search name / staff ID / designation"></div>
    <div class="col-md-3"><select name="department_id" class="sos-select"><option value="">All departments</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected(request('department_id') === $d->id)>{{ $d->name }}</option>@endforeach</select></div>
    <div class="col-md-2"><select name="status" class="sos-select"><option value="">All statuses</option>@foreach(['active','inactive','on-leave','resigned','terminated'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
    <div class="col-md-3 d-flex gap-2"><x-sos-button type="submit" variant="secondary">Filter</x-sos-button></div>
</form>
@if($employees->isEmpty())
    <x-sos-empty-state icon="briefcase" title="No {{ strtolower($title) }} found" description="Try a different filter, or add the first record." />
@else
    <x-sos-table :headers="['Staff ID', 'Name', 'Designation', 'Department', 'Type', 'Status', '']">
        @foreach($employees as $e)
        <tr>
            <td>{{ $e->employee_id }}</td>
            <td>{{ $e->fullName() }}</td>
            <td>{{ $e->designation }}</td>
            <td>{{ $e->department?->name ?? '—' }}</td>
            <td>{{ ucfirst($e->employment_type) }}</td>
            <td><x-sos-badge variant="{{ $e->status === 'active' ? 'success' : 'warning' }}">{{ ucfirst($e->status) }}</x-sos-badge></td>
            <td class="text-end"><a href="{{ route($isTeacherList ? 'teachers.show' : 'employees.show', $e) }}" class="sos-btn sos-btn-secondary sos-btn-sm">View</a></td>
        </tr>
        @endforeach
    </x-sos-table>
    <div class="mt-3"><x-sos-pagination :paginator="$employees" /></div>
@endif
</x-sos-card>
@endsection
