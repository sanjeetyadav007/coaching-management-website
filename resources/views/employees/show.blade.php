@extends('layouts.app')
@section('title', $employee->fullName())
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => $isTeacher ? 'Teachers' : 'Employees', 'url' => route($isTeacher ? 'teachers.index' : 'employees.index')], ['label' => $employee->fullName()]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">{{ $employee->fullName() }}</h1><p class="sos-page-subtitle">{{ $employee->employee_id }} · {{ $employee->designation }} · {{ $employee->department?->name ?? '—' }} · <x-sos-badge variant="{{ $employee->status === 'active' ? 'success' : 'warning' }}">{{ ucfirst($employee->status) }}</x-sos-badge></p></div>
<div class="d-flex gap-2">
<a href="{{ route($isTeacher ? 'teachers.edit' : 'employees.edit', $employee) }}" class="sos-btn sos-btn-secondary sos-btn-md">Edit</a>
@if($isTeacher)<a href="{{ route('teachers.assign', $employee) }}" class="sos-btn sos-btn-primary sos-btn-md">Assign classes / subjects</a>@endif
</div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<div class="row g-3">
<div class="col-12 col-lg-6"><x-sos-card title="Profile">
    <dl class="row mb-0 small">
        <dt class="col-4 text-muted">Date of birth</dt><dd class="col-8">{{ optional($employee->date_of_birth)->format('d M Y') ?? '—' }}</dd>
        <dt class="col-4 text-muted">Gender / Blood</dt><dd class="col-8">{{ ucfirst($employee->gender ?? '—') }} {{ $employee->blood_group ? '· '.$employee->blood_group : '' }}</dd>
        <dt class="col-4 text-muted">Phone / Email</dt><dd class="col-8">{{ $employee->phone ?? '—' }} {{ $employee->email ? '· '.$employee->email : '' }}</dd>
        <dt class="col-4 text-muted">Address</dt><dd class="col-8">{{ $employee->address ?? '—' }}</dd>
        <dt class="col-4 text-muted">Qualifications</dt><dd class="col-8">{{ $employee->qualifications ?? '—' }}</dd>
        <dt class="col-4 text-muted">Experience</dt><dd class="col-8">{{ $employee->experience_years !== null ? $employee->experience_years.' years' : '—' }}</dd>
        <dt class="col-4 text-muted">Joining date</dt><dd class="col-8">{{ optional($employee->joining_date)->format('d M Y') ?? '—' }}</dd>
        <dt class="col-4 text-muted">Contract</dt><dd class="col-8">{{ $employee->contract_type ? ucfirst($employee->contract_type) : '—' }}{{ $employee->contract_end_date ? ' until '.optional($employee->contract_end_date)->format('d M Y') : '' }}</dd>
        <dt class="col-4 text-muted">Leaving date</dt><dd class="col-8">{{ optional($employee->leaving_date)->format('d M Y') ?? '—' }}</dd>
        <dt class="col-4 text-muted">Emergency contact</dt><dd class="col-8">{{ $employee->emergency_contact_name ?? '—' }} {{ $employee->emergency_contact_phone ? '· '.$employee->emergency_contact_phone : '' }}</dd>
        <dt class="col-4 text-muted">Login account</dt><dd class="col-8">{{ $employee->user?->email ?? 'Not linked' }}</dd>
    </dl>
</x-sos-card></div>
<div class="col-12 col-lg-6">
<x-sos-card title="Assigned classes & subjects">
    @if($employee->assignments->isEmpty() && $employee->sectionsAsClassTeacher->isEmpty())
        <x-sos-empty-state icon="book-open" title="No assignments yet" description="Assign classes and subjects to this teacher." />
    @else
    <ul class="mb-0">
        @foreach($employee->sectionsAsClassTeacher as $s)<li>Class teacher — {{ $s->schoolClass?->name }} · Section {{ $s->name }}</li>@endforeach
        @foreach($employee->assignments as $a)<li>{{ ucfirst(str_replace('-', ' ', $a->assignment_type)) }} — {{ $a->schoolClass?->name }}{{ $a->subject ? ' · '.$a->subject->name : '' }}</li>@endforeach
    </ul>
    @endif
</x-sos-card>
@if($employee->assignments->isNotEmpty())
<x-sos-card title="Manage assignments">
    <x-sos-table :headers="['Type', 'Class', 'Subject', '']">
        @foreach($employee->assignments as $a)<tr><td>{{ ucfirst(str_replace('-', ' ', $a->assignment_type)) }}</td><td>{{ $a->schoolClass?->name }}</td><td>{{ $a->subject?->name ?? '—' }}</td><td class="text-end"><form action="{{ route('teachers.unassign', [$employee, $a]) }}" method="POST" class="d-inline" onsubmit="return confirm('Remove this assignment?')">@csrf @method('DELETE')<x-sos-button type="submit" variant="secondary" size="sm">Remove</x-sos-button></form></td></tr>@endforeach
    </x-sos-table>
</x-sos-card>
@endif
</div>
</div>
@endsection
