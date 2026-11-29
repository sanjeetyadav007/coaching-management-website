@extends('layouts.app')
@section('title', 'Homework')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Homework']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Homework</h1><p class="sos-page-subtitle">Submissions, pending students and grading.</p></div>@can('homework.edit')<a href="{{ route('homework.edit', $homework) }}" class="sos-btn sos-btn-secondary">Edit</a>@endcan</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="{{ $homework->title }}">
<p><strong>{{ $homework->subject?->name }}</strong> · {{ $homework->schoolClass?->name }} {{ $homework->section?->name ?? '' }} · Assigned {{ $homework->assigned_date->format('d M Y') }} · Due {{ $homework->due_date->format('d M Y') }} @if($homework->max_marks)· Max marks {{ $homework->max_marks }}@endif</p>
<p>{{ $homework->description ?? 'No description.' }}</p>
@if($homework->attachment_path)<p><a href="{{ route('homework.attachment.download', $homework) }}" class="sos-btn sos-btn-secondary sos-btn-sm">Download attachment</a></p>@endif
</x-sos-card>
@auth
@if(auth()->user()->hasRoleName('Student'))
<x-sos-card title="Your submission" class="mt-3">
@php $mine = $homework->submissions->firstWhere('student_id', \App\Models\Student::where('user_id', auth()->id())->first()?->id); @endphp
@if($mine)<p>Status: <strong>{{ ucfirst($mine->status) }}</strong>@if($mine->marks !== null) · Marks: {{ $mine->marks }}@endif</p>@if($mine->feedback)<p>Feedback: {{ $mine->feedback }}</p>@endif@endif
<form method="POST" action="{{ route('homework.submit', $homework) }}" enctype="multipart/form-data">@csrf
<div class="row g-3"><div class="col-md-8"><label class="form-label">Your answer</label><textarea name="answer_text" class="sos-input" rows="4">{{ old('answer_text', $mine?->answer_text) }}</textarea></div>
<div class="col-md-4"><label class="form-label">File (optional)</label><input type="file" name="attachment" class="sos-input"></div></div>
<div class="mt-3"><x-sos-button type="submit" variant="primary">Submit homework</x-sos-button></div></form></x-sos-card>
@endif
@endauth
<x-sos-card title="Submissions ({{ $homework->submissions->count() }})" class="mt-3">
@if($homework->submissions->isEmpty())<x-sos-empty-state icon="inbox" title="No submissions yet" description="Students submit from this page." />@else
<x-sos-table :headers="['Student', 'Submitted', 'Status', 'Marks', 'Feedback', '']">
@foreach($homework->submissions as $sub)<tr><td>{{ $sub->student?->fullName() }}</td><td>{{ $sub->submitted_at?->format('d M Y H:i') ?? '—' }}</td><td>{{ ucfirst($sub->status) }}</td><td>{{ $sub->marks ?? '—' }}</td><td>{{ $sub->feedback ?? '—' }}</td>
<td class="text-end">@can('homework.edit')<form method="POST" action="{{ route('homework.grade', $sub) }}" class="d-inline-flex gap-1">@csrf<input type="number" name="marks" value="{{ $sub->marks }}" min="0" class="sos-input" style="width:80px" placeholder="Marks"><input name="feedback" value="{{ $sub->feedback }}" class="sos-input" style="width:160px" placeholder="Feedback"><button class="sos-btn sos-btn-primary sos-btn-sm">Grade</button></form>@endcan</td></tr>@endforeach
</x-sos-table>@endif</x-sos-card>
<x-sos-card title="Pending submissions ({{ $pending->count() }})" class="mt-3">
@if($pending->isEmpty())<p class="text-muted">Everyone has submitted.</p>@else
<x-sos-table :headers="['Student', 'Admission no.']">@foreach($pending as $st)<tr><td>{{ $st->fullName() }}</td><td>{{ $st->admission_no }}</td></tr>@endforeach</x-sos-table>@endif</x-sos-card>
@endsection
