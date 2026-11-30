@extends('layouts.app')
@section('title', 'Marks Entry — ' . ($subject->subject?->name ?? 'Subject'))
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Examinations', 'url' => route('exams.index')], ['label' => $exam->name, 'url' => route('exams.show', $exam)], ['label' => 'Marks']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Marks Entry — {{ $subject->subject?->name ?? 'Subject' }}</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Enter marks — max {{ $subject->max_marks }}, passing {{ $subject->passing_marks }}">
@if($exam->status === 'published')<div class="alert alert-warning">This exam is published. Marks can only change through the result-correction workflow.</div>@endif
@if($students->isEmpty())<x-sos-empty-state icon="users" title="No students" description="No active students in this class/section." />@else
<form method="POST" action="{{ route('exams.marks.store', [$exam, $subject]) }}">@csrf
<x-sos-table :headers="['Student', 'Admission No.', 'Marks obtained', 'Absent']">
@foreach($students as $st)<tr><td>{{ $st->fullName() }}</td><td>{{ $st->admission_no }}</td>
<td><input name="marks[{{ $st->id }}][marks_obtained]" type="number" step="0.5" min="0" max="{{ $subject->max_marks }}" class="sos-input" value="{{ $marks[$st->id]->marks_obtained ?? '' }}" {{ $exam->status === 'published' ? 'disabled' : '' }}></td>
<td><input name="marks[{{ $st->id }}][is_absent]" type="checkbox" value="1" {{ ($marks[$st->id]->is_absent ?? false) ? 'checked' : '' }} {{ $exam->status === 'published' ? 'disabled' : '' }}></td></tr>@endforeach
</x-sos-table>
@if($exam->status !== 'published')<x-sos-button type="submit" variant="primary" class="mt-3">Save marks</x-sos-button>@endif</form>@endif</x-sos-card>
@endsection
