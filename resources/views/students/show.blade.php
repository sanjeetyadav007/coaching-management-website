@extends('layouts.app')
@section('title', $student->fullName())
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Students', 'url' => route('students.index')], ['label' => $student->fullName()]]" />@endsection
@section('content')
@php
$tabs = ['overview' => 'Overview', 'personal' => 'Personal', 'parents' => 'Parents/Guardians', 'academic' => 'Academic history', 'attendance' => 'Attendance', 'fees' => 'Fees', 'examinations' => 'Examinations', 'homework' => 'Homework', 'documents' => 'Documents', 'discipline' => 'Discipline', 'activity' => 'Activity history'];
@endphp
<div class="sos-page-header"><div>
    <h1 class="sos-page-title">{{ $student->fullName() }}</h1>
    <p class="sos-page-subtitle">{{ $student->admission_no }} · {{ $student->student_id }} · {{ $student->schoolClass?->name ?? '—' }} {{ $student->section?->name ? '· Sec '.$student->section->name : '' }} · <x-sos-badge variant="{{ $student->status === 'active' ? 'success' : 'warning' }}">{{ ucfirst($student->status) }}</x-sos-badge></p>
</div>
<div class="d-flex gap-2 flex-wrap">
    <a href="{{ route('students.id-card', $student) }}" class="sos-btn sos-btn-secondary sos-btn-md">ID card</a>
    @can('students.edit')<a href="{{ route('students.edit', $student) }}" class="sos-btn sos-btn-secondary sos-btn-md">Edit</a>@endcan
</div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="mb-3 d-flex flex-wrap gap-2">
@foreach($tabs as $key => $label)
    <a href="{{ route('students.show', $student) }}?tab={{ $key }}" class="sos-btn sos-btn-{{ $tab === $key ? 'primary' : 'secondary' }} sos-btn-sm">{{ $label }}</a>
@endforeach
</div>

@if($tab === 'overview')
<div class="row g-3">
    <div class="col-12 col-lg-6"><x-sos-card title="Profile summary">
        <dl class="row mb-0 small">
            <dt class="col-4 text-muted">Admission No.</dt><dd class="col-8">{{ $student->admission_no }}</dd>
            <dt class="col-4 text-muted">Student ID</dt><dd class="col-8">{{ $student->student_id }}</dd>
            <dt class="col-4 text-muted">Class / Section</dt><dd class="col-8">{{ $student->schoolClass?->name ?? '—' }} {{ $student->section?->name ? '· '.$student->section->name : '' }}</dd>
            <dt class="col-4 text-muted">Date of birth</dt><dd class="col-8">{{ optional($student->date_of_birth)->format('d M Y') ?? '—' }}</dd>
            <dt class="col-4 text-muted">Gender</dt><dd class="col-8">{{ ucfirst($student->gender ?? '—') }}</dd>
            <dt class="col-4 text-muted">House</dt><dd class="col-8">{{ $student->house ?? '—' }}</dd>
            <dt class="col-4 text-muted">Admission date</dt><dd class="col-8">{{ optional($student->admission_date)->format('d M Y') ?? '—' }}</dd>
            <dt class="col-4 text-muted">Session</dt><dd class="col-8">{{ $student->academicSession?->name ?? '—' }}</dd>
        </dl>
    </x-sos-card></div>
    <div class="col-12 col-lg-6"><x-sos-card title="Parents / Guardians">
        @if($student->parents->isEmpty())<x-sos-empty-state icon="users" title="No parents linked yet" description="Link parents from the Parents module." />@else
        <ul class="mb-0">@foreach($student->parents as $p)<li>{{ $p->fullName() }} ({{ $p->pivot->relationship }}) — {{ $p->phone }}</li>@endforeach</ul>@endif
    </x-sos-card></div>
    <div class="col-12 col-lg-6"><x-sos-card title="ID card QR">
        <div class="d-flex align-items-center gap-3"><img src="{{ $qrDataUri }}" alt="Student QR code" style="width:110px"><p class="text-muted small mb-0">Scan to verify this student.<br><a href="{{ route('students.id-card', $student) }}">Open printable ID card</a></p></div>
    </x-sos-card></div>
    @can('students.edit')
    <div class="col-12 col-lg-6"><x-sos-card title="Actions">
        <form action="{{ route('students.transfer', $student) }}" method="POST" class="d-flex gap-2 mb-2">@csrf
            <select name="class_id" class="sos-select" required><option value="">Transfer to class…</option>@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
            <x-sos-button type="submit" variant="secondary" size="sm">Transfer</x-sos-button>
        </form>
        <form action="{{ route('students.promote', $student) }}" method="POST" class="d-flex gap-2 mb-2">@csrf
            <select name="class_id" class="sos-select" required><option value="">Promote to class…</option>@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
            <x-sos-button type="submit" variant="secondary" size="sm">Promote</x-sos-button>
        </form>
        <div class="d-flex gap-2">
            <form action="{{ route('students.withdraw', $student) }}" method="POST" onsubmit="return confirm('Mark this student as withdrawn?')">@csrf<x-sos-button type="submit" variant="secondary" size="sm">Withdraw</x-sos-button></form>
            <form action="{{ route('students.alumni', $student) }}" method="POST" onsubmit="return confirm('Move this student to alumni?')">@csrf<x-sos-button type="submit" variant="secondary" size="sm">Move to alumni</x-sos-button></form>
        </div>
    </x-sos-card></div>
    @endcan
</div>
@elseif($tab === 'personal')
<x-sos-card title="Personal information">
    <dl class="row mb-0">
        <dt class="col-4 col-md-3 text-muted">Full name</dt><dd class="col-8 col-md-9">{{ $student->fullName() }}</dd>
        <dt class="col-4 col-md-3 text-muted">Date of birth</dt><dd class="col-8 col-md-9">{{ optional($student->date_of_birth)->format('d M Y') ?? '—' }}</dd>
        <dt class="col-4 col-md-3 text-muted">Gender</dt><dd class="col-8 col-md-9">{{ ucfirst($student->gender ?? '—') }}</dd>
        <dt class="col-4 col-md-3 text-muted">Blood group</dt><dd class="col-8 col-md-9">{{ $student->blood_group ?? '—' }}</dd>
        <dt class="col-4 col-md-3 text-muted">Phone</dt><dd class="col-8 col-md-9">{{ $student->phone ?? '—' }}</dd>
        <dt class="col-4 col-md-3 text-muted">Email</dt><dd class="col-8 col-md-9">{{ $student->email ?? '—' }}</dd>
        <dt class="col-4 col-md-3 text-muted">Address</dt><dd class="col-8 col-md-9">{{ $student->address ?? '—' }}{{ $student->city ? ', '.$student->city : '' }}{{ $student->state ? ', '.$student->state : '' }} {{ $student->pincode ?? '' }}</dd>
        <dt class="col-4 col-md-3 text-muted">Emergency contact</dt><dd class="col-8 col-md-9">{{ $student->emergency_contact_name ?? '—' }} {{ $student->emergency_contact_phone ? '· '.$student->emergency_contact_phone : '' }}</dd>
        <dt class="col-4 col-md-3 text-muted">Previous school</dt><dd class="col-8 col-md-9">{{ $student->previous_school ?? '—' }} {{ $student->previous_class ? '('.$student->previous_class.')' : '' }}</dd>
        <dt class="col-4 col-md-3 text-muted">Medical information</dt><dd class="col-8 col-md-9">@if($canViewMedical){{ $student->medical_info ?? 'None recorded' }}@else<span class="text-muted">Restricted — visible only to authorised roles (senior staff, class teacher, admission officer).</span>@endif</dd>
    </dl>
</x-sos-card>
@elseif($tab === 'parents')
<x-sos-card title="Parents & guardians">
    @if($student->parents->isEmpty())
        <x-sos-empty-state icon="users" title="No parents linked yet" description="Link parents from the Parents module." />
    @else
    <x-sos-table :headers="['Name', 'Relationship', 'Phone', 'Email', 'Primary', 'Emergency']">
        @foreach($student->parents as $p)<tr><td>{{ $p->fullName() }}</td><td>{{ ucfirst($p->pivot->relationship) }}</td><td>{{ $p->phone }}</td><td>{{ $p->email ?? '—' }}</td><td>{{ $p->pivot->is_primary ? 'Yes' : 'No' }}</td><td>{{ $p->pivot->is_emergency_contact ? 'Yes' : 'No' }}</td></tr>@endforeach
    </x-sos-table>
    @endif
</x-sos-card>
@elseif($tab === 'academic')
<x-sos-card title="Academic history">
    @php $history = $activities->whereIn('action', ['promote', 'transfer', 'create']); @endphp
    @if($history->isEmpty())
        <x-sos-empty-state icon="book-open" title="No academic history yet" description="Promotions and transfers are recorded here." />
    @else
    <x-sos-table :headers="['When', 'Action', 'Details']">
        @foreach($history as $a)<tr><td>{{ $a->created_at->format('d M Y, h:i A') }}</td><td>{{ ucfirst($a->action) }}</td><td>{{ json_encode($a->new_values ?? []) }}</td></tr>@endforeach
    </x-sos-table>
    @endif
    <p class="text-muted small mt-3 mb-0">Current: {{ $student->schoolClass?->name ?? '—' }} · Session {{ $student->academicSession?->name ?? '—' }}. Subjects, syllabus and lesson plans arrive in Phase 3.</p>
</x-sos-card>
@elseif($tab === 'attendance')
<x-sos-card title="Attendance">
    @if($student->attendanceRecords->isEmpty())
        <x-sos-empty-state icon="calendar-check" title="No attendance records yet" description="Attendance is recorded in Phase 3. Existing demo records (if any) appear here." />
    @else
    <p class="text-muted small">Present: {{ $student->attendanceRecords->where('status', 'present')->count() }} · Absent: {{ $student->attendanceRecords->where('status', 'absent')->count() }} · Late: {{ $student->attendanceRecords->where('status', 'late')->count() }}</p>
    <x-sos-table :headers="['Date', 'Status']">
        @foreach($student->attendanceRecords->sortByDesc('date')->take(30) as $r)<tr><td>{{ \Carbon\Carbon::parse($r->date)->format('d M Y') }}</td><td>{{ ucfirst($r->status) }}</td></tr>@endforeach
    </x-sos-table>
    @endif
</x-sos-card>
@elseif($tab === 'fees')
<x-sos-card title="Fees & payments">
    @if($student->feeDemands->isEmpty())
        <x-sos-empty-state icon="wallet" title="No fee demands yet" description="Fee demands are generated in Phase 4. Existing demo demands (if any) appear here." />
    @else
    <x-sos-table :headers="['Fee head', 'Billing month', 'Amount', 'Status']">
        @foreach($student->feeDemands as $d)<tr><td>{{ $d->fee_head }}</td><td>{{ $d->billing_month }}</td><td>₹{{ number_format($d->amount, 2) }}</td><td>{{ ucfirst($d->status) }}</td></tr>@endforeach
    </x-sos-table>
    @endif
</x-sos-card>
@elseif($tab === 'examinations')
<x-sos-card title="Examinations"><x-sos-empty-state icon="file-text" title="No examination records yet" description="Examinations, marks and report cards arrive in Phase 5." /></x-sos-card>
@elseif($tab === 'homework')
<x-sos-card title="Homework"><x-sos-empty-state icon="notebook-pen" title="No homework assigned yet" description="Homework and assignments arrive in Phase 3." /></x-sos-card>
@elseif($tab === 'documents')
<x-sos-card title="Documents">
    @can('students.edit')
    <form action="{{ route('students.documents.store', $student) }}" method="POST" enctype="multipart/form-data" class="row g-2 mb-3">@csrf
        <div class="col-md-3"><input type="text" name="type" class="sos-input" placeholder="Type (e.g. Birth certificate)" required></div>
        <div class="col-md-4"><input type="text" name="title" class="sos-input" placeholder="Title" required></div>
        <div class="col-md-3"><input type="file" name="file" class="sos-input" required></div>
        <div class="col-md-2"><x-sos-button type="submit" variant="primary" size="sm">Upload</x-sos-button></div>
    </form>
    @endcan
    @if($student->documents->isEmpty())
        <x-sos-empty-state icon="folder-open" title="No documents uploaded" description="Birth certificate, previous report cards, photos and other documents live here." />
    @else
    <x-sos-table :headers="['Type', 'Title', 'Uploaded by', 'When', '']">
        @foreach($student->documents as $d)<tr><td>{{ $d->type }}</td><td>{{ $d->title }}</td><td>{{ $d->uploadedBy?->name ?? '—' }}</td><td>{{ $d->created_at->format('d M Y') }}</td><td class="text-end"><a href="{{ route('students.documents.download', [$student, $d]) }}" class="sos-btn sos-btn-secondary sos-btn-sm">Download</a>@can('students.edit')<form action="{{ route('students.documents.destroy', [$student, $d]) }}" method="POST" class="d-inline" onsubmit="return confirm('Remove this document?')">@csrf @method('DELETE')<x-sos-button type="submit" variant="secondary" size="sm">Remove</x-sos-button></form>@endcan</td></tr>@endforeach
    </x-sos-table>
    @endif
</x-sos-card>
@elseif($tab === 'discipline')
<x-sos-card title="Discipline"><x-sos-empty-state icon="shield-alert" title="No discipline records" description="Behaviour records, incidents and counselling notes arrive in Phase 3." /></x-sos-card>
@elseif($tab === 'activity')
<x-sos-card title="Activity history">
    @if($activities->isEmpty())
        <x-sos-empty-state icon="history" title="No activity recorded yet" description="Registrations, transfers, promotions and edits are logged here." />
    @else
    <x-sos-table :headers="['When', 'Action', 'By', 'Details']">
        @foreach($activities as $a)<tr><td>{{ $a->created_at->format('d M Y, h:i A') }}</td><td>{{ ucfirst($a->action) }}</td><td>{{ $a->user?->name ?? 'System' }}</td><td>{{ json_encode($a->new_values ?? $a->old_values ?? []) }}</td></tr>@endforeach
    </x-sos-table>
    @endif
</x-sos-card>
@endif
@endsection
