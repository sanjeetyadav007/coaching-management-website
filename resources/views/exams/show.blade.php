@extends('layouts.app')
@section('title', $exam->name)
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Examinations', 'url' => route('exams.index')], ['label' => $exam->name]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">{{ $exam->name }}</h1><p class="sos-page-subtitle"></p></div>@can('exams.edit')<a href="{{ route('exams.edit', $exam) }}" class="sos-btn sos-btn-secondary">Edit</a>@endcan
@can('exams.approve')@if($exam->status !== 'published')<form method="POST" action="{{ route('exams.publish', $exam) }}" class="d-inline" onsubmit="return confirm('Publish results? Parents will be notified and marks can then only change via the correction workflow.')">@csrf<button class="sos-btn sos-btn-primary" type="submit">Publish results</button></form>@endif @endcan</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Exam details">
<p><strong>Category:</strong> {{ $exam->category?->name ?? '—' }} &nbsp; <strong>Class:</strong> {{ $exam->schoolClass?->name ?? '—' }}{{ $exam->section ? ' – '.$exam->section->name : '' }} &nbsp; <strong>Dates:</strong> {{ $exam->start_date?->format('d M Y') }} – {{ $exam->end_date?->format('d M Y') }} &nbsp; <strong>Status:</strong> {{ ucfirst($exam->status) }}@if($exam->published_at) &nbsp; <strong>Published:</strong> {{ $exam->published_at->format('d M Y, h:i A') }}@endif</p>
<p>{{ $exam->remarks ?? '' }}</p></x-sos-card>
<x-sos-card title="Subjects & schedule">
@can('exams.create')<a href="{{ route('exams.subjects.create', $exam) }}" class="sos-btn sos-btn-primary sos-btn-sm mb-3">Add subject</a>@endcan
@if($exam->subjects->isEmpty())<x-sos-empty-state icon="book-open" title="No subjects yet" description="Add subjects with maximum and passing marks, dates, rooms and invigilators." />@else
<x-sos-table :headers="['Subject', 'Max', 'Passing', 'Date', 'Time', 'Room', 'Invigilator', '']">
@foreach($exam->subjects as $s)<tr>
<td>{{ $s->subject?->name ?? '—' }}</td><td>{{ $s->max_marks }}</td><td>{{ $s->passing_marks }}</td>
<td>{{ $s->exam_date?->format('d M Y') ?? '—' }}</td><td>{{ $s->start_time ?? '—' }} – {{ $s->end_time ?? '—' }}</td>
<td>{{ $s->classroom?->name ?? '—' }}</td><td>{{ $s->invigilator?->fullName() ?? '—' }}</td>
<td class="text-end"><a href="{{ route('exams.marks.form', [$exam, $s]) }}" class="sos-btn sos-btn-secondary sos-btn-sm">Marks</a>
@can('exams.edit')<form method="POST" action="{{ route('exams.marks.verify', [$exam, $s]) }}" class="d-inline">@csrf<button class="sos-btn sos-btn-secondary sos-btn-sm" type="submit">Verify marks</button></form>@endcan
@can('exams.delete')<form method="POST" action="{{ route('exams.subjects.destroy', [$exam, $s]) }}" class="d-inline" onsubmit="return confirm('Remove this subject?')">@csrf @method('DELETE')<button class="sos-btn sos-btn-secondary sos-btn-sm" type="submit">Remove</button></form>@endcan</td></tr>@endforeach
</x-sos-table>@endif</x-sos-card>
<x-sos-card title="Results">
<a href="{{ route('exams.results', $exam) }}" class="sos-btn sos-btn-secondary sos-btn-sm mb-3">View results & ranks</a>
@if($exam->results->isEmpty())<p class="text-muted">No results computed yet. Enter marks, then publish to compute totals, grades and ranks.</p>@else
<x-sos-table :headers="['Student', 'Total', 'Percentage', 'Grade', 'Rank', 'Status']">
@foreach($topResults as $r)<tr><td>{{ $r->student?->fullName() ?? '—' }}</td><td>{{ $r->total_marks }} / {{ $r->max_marks }}</td><td>{{ $r->percentage }}%</td><td>{{ $r->grade }}</td><td>{{ $r->rank ?? '—' }}</td><td>{{ ucfirst($r->status) }}</td></tr>@endforeach
</x-sos-table>@endif</x-sos-card>
<x-sos-card title="Result corrections">
@can('exams.create')<form method="POST" action="{{ route('exams.corrections.store', $exam) }}" class="row g-2 mb-3">@csrf
<div class="col-md-3"><select name="student_id" class="sos-input" required><option value="">Student</option>@foreach($exam->results as $r)<option value="{{ $r->student_id }}">{{ $r->student?->fullName() }}</option>@endforeach</select></div>
<div class="col-md-3"><select name="subject_id" class="sos-input"><option value="">Subject</option>@foreach($exam->subjects as $s)<option value="{{ $s->subject_id }}">{{ $s->subject?->name }}</option>@endforeach</select></div>
<div class="col-md-2"><input name="new_marks" type="number" step="0.5" min="0" class="sos-input" placeholder="New marks" required></div>
<div class="col-md-3"><input name="reason" class="sos-input" placeholder="Reason for correction" required></div>
<div class="col-md-1"><x-sos-button type="submit" variant="secondary">Request</x-sos-button></div></form>@endcan
@if($corrections->isEmpty())<p class="text-muted">No corrections requested. Published results change only through this workflow, with an audit trail.</p>@else
<x-sos-table :headers="['Student', 'Subject', 'Old', 'New', 'Reason', 'Status', '']">
@foreach($corrections as $c)<tr><td>{{ $c->student?->fullName() ?? '—' }}</td><td>{{ $c->subject?->name ?? '—' }}</td><td>{{ $c->old_marks ?? '—' }}</td><td>{{ $c->new_marks }}</td><td>{{ $c->reason }}</td><td>{{ ucfirst($c->status) }}</td>
<td class="text-end">@can('exams.approve')@if($c->status === 'pending')<form method="POST" action="{{ route('exams.corrections.review', [$exam, $c]) }}" class="d-inline">@csrf<input type="hidden" name="approve" value="1"><button class="sos-btn sos-btn-primary sos-btn-sm" type="submit">Approve</button></form>
<form method="POST" action="{{ route('exams.corrections.review', [$exam, $c]) }}" class="d-inline">@csrf<input type="hidden" name="approve" value="0"><button class="sos-btn sos-btn-secondary sos-btn-sm" type="submit">Reject</button></form>@endif @endcan</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$corrections" /></div>@endif</x-sos-card>
@endsection
