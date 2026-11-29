@extends('layouts.app')
@section('title', 'Students')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Students']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Students</h1><p class="sos-page-subtitle">Student information system. Parents see only their linked children; teachers see only their assigned classes.</p></div>
<div class="d-flex gap-2 flex-wrap">
@can('students.create')<x-sos-button href="{{ route('students.create') }}" variant="primary" icon="user-plus">Register student</x-sos-button><x-sos-button href="{{ route('students.import') }}" variant="secondary" icon="upload">Bulk import</x-sos-button>@endcan
@can('students.export')<x-sos-button href="{{ route('students.export', ['format' => 'xlsx']) }}" variant="secondary" icon="download">Export Excel</x-sos-button><x-sos-button href="{{ route('students.export', ['format' => 'csv']) }}" variant="secondary" icon="file-text">Export CSV</x-sos-button>@endcan
</div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(session('import_failures'))
<div class="alert alert-warning"><strong>Import: some rows were skipped.</strong><ul class="mb-0">@foreach(session('import_failures') as $f)<li>Row {{ $f['row'] }}: {{ $f['message'] }}</li>@endforeach</ul></div>
@endif
<x-sos-card title="All students">
<form method="GET" class="row g-2 mb-3">
    <div class="col-md-3"><input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="sos-input" placeholder="Search name / admission no. / student ID"></div>
    <div class="col-md-2"><select name="class_id" class="sos-select"><option value="">All classes</option>@foreach($classes as $c)<option value="{{ $c->id }}" @selected(($filters['class_id'] ?? '') === $c->id)>{{ $c->name }}</option>@endforeach</select></div>
    <div class="col-md-2"><select name="section_id" class="sos-select"><option value="">All sections</option>@foreach($sections as $s)<option value="{{ $s->id }}" @selected(($filters['section_id'] ?? '') === $s->id)>{{ $s->name }}</option>@endforeach</select></div>
    <div class="col-md-2"><select name="status" class="sos-select"><option value="">All statuses</option>@foreach(['active','inactive','transferred','withdrawn','alumni','suspended'] as $st)<option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ ucfirst($st) }}</option>@endforeach</select></div>
    <div class="col-md-3 d-flex gap-2"><x-sos-button type="submit" variant="secondary">Filter</x-sos-button><a href="{{ route('students.index') }}" class="sos-btn sos-btn-secondary sos-btn-md">Clear</a></div>
</form>
@if($students->isEmpty())
    <x-sos-empty-state icon="users" title="No students found" description="Try a different filter, or register the first student." />
@else
    <x-sos-table :headers="['Admission No.', 'Student', 'Class', 'Gender', 'Status', 'Admission Date', '']">
        @foreach($students as $student)
        <tr>
            <td>{{ $student->admission_no }}<br><span class="text-muted small">{{ $student->student_id }}</span></td>
            <td>{{ $student->fullName() }}</td>
            <td>{{ $student->schoolClass?->name ?? '—' }} {{ $student->section?->name ? '· '.$student->section->name : '' }}</td>
            <td>{{ ucfirst($student->gender ?? '—') }}</td>
            <td><x-sos-badge variant="{{ $student->status === 'active' ? 'success' : 'warning' }}">{{ ucfirst($student->status) }}</x-sos-badge></td>
            <td>{{ optional($student->admission_date)->format('d M Y') ?? '—' }}</td>
            <td class="text-end"><a href="{{ route('students.show', $student) }}" class="sos-btn sos-btn-secondary sos-btn-sm">View</a></td>
        </tr>
        @endforeach
    </x-sos-table>
    <div class="mt-3"><x-sos-pagination :paginator="$students" /></div>
@endif
</x-sos-card>
@endsection
