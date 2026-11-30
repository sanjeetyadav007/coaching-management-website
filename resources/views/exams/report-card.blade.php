@extends('layouts.app')
@section('title', 'Report Card — ' . ($student->fullName()))
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Examinations', 'url' => route('exams.index')], ['label' => $exam->name, 'url' => route('exams.show', $exam)], ['label' => 'Report Card']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Report Card — {{ $student->fullName() }}</h1><p class="sos-page-subtitle"></p></div><a href="{{ route('exams.report-card.pdf', [$exam, $student]) }}" class="sos-btn sos-btn-primary">Download PDF</a></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="{{ $exam->name }} — {{ $exam->schoolClass?->name ?? '' }}{{ $exam->section ? ' – '.$exam->section->name : '' }}">
<p><strong>Student:</strong> {{ $student->fullName() }} ({{ $student->admission_no }}) &nbsp; <strong>Class:</strong> {{ $student->schoolClass?->name ?? '—' }} – {{ $student->section?->name ?? '—' }}</p>
<x-sos-table :headers="['Subject', 'Max marks', 'Obtained', 'Grade', 'Status']">
@foreach($marks as $m)<tr><td>{{ $m->examSubject->subject?->name ?? '—' }}</td><td>{{ $m->examSubject->max_marks }}</td><td>{{ $m->is_absent ? 'Absent' : ($m->marks_obtained ?? '—') }}</td><td>{{ \App\Services\GradingService::gradeFor($m->examSubject->max_marks > 0 ? (($m->is_absent ? 0 : (float)($m->marks_obtained ?? 0)) / $m->examSubject->max_marks * 100) : 0, $exam->school_id)['grade'] }}</td><td>{{ $m->is_absent || (float)($m->marks_obtained ?? 0) < $m->examSubject->passing_marks ? 'Fail' : 'Pass' }}</td></tr>@endforeach
</x-sos-table>
<p class="mt-3"><strong>Total:</strong> {{ $result->total_marks }} / {{ $result->max_marks }} &nbsp; <strong>Percentage:</strong> {{ $result->percentage }}% &nbsp; <strong>Grade:</strong> {{ $result->grade }} &nbsp; <strong>GPA:</strong> {{ $result->gpa ?? '—' }} &nbsp; <strong>Rank:</strong> {{ $result->rank ?? '—' }} &nbsp; <strong>Result:</strong> {{ ucfirst($result->status) }}</p>
<p><strong>Attendance:</strong> {{ $result->attendance_percentage !== null ? $result->attendance_percentage.'%' : 'Not recorded' }}</p>
<p><strong>Teacher remarks:</strong> {{ $result->teacher_remarks ?? '—' }}</p>
<p><strong>Principal remarks:</strong> {{ $result->principal_remarks ?? '—' }}</p>
<p class="text-muted">Signatures: Class Teacher ________________ &nbsp; Principal ________________</p></x-sos-card>
@endsection
