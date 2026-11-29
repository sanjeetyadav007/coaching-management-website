@extends('layouts.app')
@section('title', $admission->fullName())
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Admissions', 'url' => route('admissions.index')], ['label' => $admission->fullName()]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">{{ $admission->fullName() }}</h1><p class="sos-page-subtitle">{{ $admission->application_no }} · Applied for {{ $admission->schoolClass?->name ?? '—' }} · <x-sos-badge variant="{{ in_array($admission->status, ['approved', 'enrolled']) ? 'success' : ($admission->status === 'rejected' ? 'danger' : 'neutral') }}">{{ ucfirst(str_replace('_', ' ', $admission->status)) }}</x-sos-badge></p></div>
@can('admissions.edit')<a href="{{ route('admissions.edit', $admission) }}" class="sos-btn sos-btn-secondary sos-btn-md">Edit</a>@endcan</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="row g-3">
<div class="col-12 col-lg-6"><x-sos-card title="Applicant">
    <dl class="row mb-0 small">
        <dt class="col-4 text-muted">Date of birth</dt><dd class="col-8">{{ optional($admission->date_of_birth)->format('d M Y') ?? '—' }}</dd>
        <dt class="col-4 text-muted">Gender</dt><dd class="col-8">{{ ucfirst($admission->gender ?? '—') }}</dd>
        <dt class="col-4 text-muted">Phone / Email</dt><dd class="col-8">{{ $admission->phone ?? '—' }} {{ $admission->email ? '· '.$admission->email : '' }}</dd>
        <dt class="col-4 text-muted">Father</dt><dd class="col-8">{{ $admission->father_name ?? '—' }} {{ $admission->father_phone ? '· '.$admission->father_phone : '' }}</dd>
        <dt class="col-4 text-muted">Mother</dt><dd class="col-8">{{ $admission->mother_name ?? '—' }} {{ $admission->mother_phone ? '· '.$admission->mother_phone : '' }}</dd>
        <dt class="col-4 text-muted">Previous school</dt><dd class="col-8">{{ $admission->previous_school ?? '—' }}</dd>
        <dt class="col-4 text-muted">Admission fee</dt><dd class="col-8">{{ $admission->admission_fee ? '₹'.number_format($admission->admission_fee, 2) : 'Not set' }}</dd>
        <dt class="col-4 text-muted">Assessment</dt><dd class="col-8">{{ $admission->assessment_score !== null ? $admission->assessment_score.' / 100' : 'Not assessed' }}{{ $admission->assessment_remarks ? ' — '.$admission->assessment_remarks : '' }}</dd>
        <dt class="col-4 text-muted">Notes</dt><dd class="col-8">{{ $admission->notes ?? '—' }}</dd>
        @if($admission->enrolledStudent)<dt class="col-4 text-muted">Enrolled as</dt><dd class="col-8"><a href="{{ route('students.show', $admission->enrolledStudent) }}">{{ $admission->enrolledStudent->admission_no }}</a></dd>@endif
    </dl>
</x-sos-card></div>
<div class="col-12 col-lg-6"><x-sos-card title="Workflow">
    @can('admissions.edit')
    <div class="d-flex flex-wrap gap-2 mb-3">
        <form action="{{ route('admissions.status', $admission) }}" method="POST">@csrf<input type="hidden" name="status" value="verified"><x-sos-button type="submit" variant="secondary" size="sm">Mark verified</x-sos-button></form>
        <form action="{{ route('admissions.status', $admission) }}" method="POST">@csrf<input type="hidden" name="status" value="waitlisted"><x-sos-button type="submit" variant="secondary" size="sm">Waitlist</x-sos-button></form>
        <form action="{{ route('admissions.status', $admission) }}" method="POST" onsubmit="return confirm('Reject this application?')">@csrf<input type="hidden" name="status" value="rejected"><x-sos-button type="submit" variant="secondary" size="sm">Reject</x-sos-button></form>
    </div>
    <form action="{{ route('admissions.assess', $admission) }}" method="POST" class="row g-2 mb-3">@csrf
        <div class="col-4"><input type="number" name="assessment_score" step="0.01" min="0" max="100" class="sos-input" placeholder="Score / 100" value="{{ $admission->assessment_score }}" required></div>
        <div class="col-5"><input type="text" name="assessment_remarks" class="sos-input" placeholder="Remarks" value="{{ $admission->assessment_remarks }}"></div>
        <div class="col-3"><x-sos-button type="submit" variant="secondary" size="sm">Record assessment</x-sos-button></div>
    </form>
    @endcan
    @can('admissions.approve')
    <div class="d-flex gap-2">
        @if($admission->status !== 'approved' && $admission->status !== 'enrolled')<form action="{{ route('admissions.approve', $admission) }}" method="POST">@csrf<x-sos-button type="submit" variant="primary" size="sm">Approve</x-sos-button></form>@endif
        @if($admission->status === 'approved')<form action="{{ route('admissions.enrol', $admission) }}" method="POST" onsubmit="return confirm('Enrol this applicant as a student?')">@csrf<x-sos-button type="submit" variant="primary" size="sm">Enrol as student</x-sos-button></form>@endif
    </div>
    @endcan
    @if($admission->status === 'enrolled')<p class="text-muted small mb-0">Enrolled. See the linked student record above.</p>@endif
</x-sos-card></div>
<div class="col-12"><x-sos-card title="Follow-up notes">
    @can('admissions.edit')
    <form action="{{ route('admissions.follow-ups.store', $admission) }}" method="POST" class="row g-2 mb-3">@csrf
        <div class="col-md-6"><input type="text" name="note" class="sos-input" placeholder="Follow-up note" required></div>
        <div class="col-md-2"><select name="method" class="sos-select"><option value="call">Call</option><option value="email">Email</option><option value="visit">Visit</option><option value="whatsapp">WhatsApp</option><option value="other">Other</option></select></div>
        <div class="col-md-2"><input type="date" name="next_follow_up_date" class="sos-input"></div>
        <div class="col-md-2"><x-sos-button type="submit" variant="primary" size="sm">Add note</x-sos-button></div>
    </form>
    @endcan
    @if($admission->followUps->isEmpty())
        <x-sos-empty-state icon="message-square" title="No follow-ups yet" description="Calls, emails and visits with the family are logged here." />
    @else
    <x-sos-table :headers="['When', 'By', 'Method', 'Note', 'Next follow-up']">
        @foreach($admission->followUps as $f)<tr><td>{{ $f->created_at->format('d M Y, h:i A') }}</td><td>{{ $f->user?->name ?? '—' }}</td><td>{{ ucfirst($f->method) }}</td><td>{{ $f->note }}</td><td>{{ optional($f->next_follow_up_date)->format('d M Y') ?? '—' }}</td></tr>@endforeach
    </x-sos-table>
    @endif
</x-sos-card></div>
</div>
@endsection
