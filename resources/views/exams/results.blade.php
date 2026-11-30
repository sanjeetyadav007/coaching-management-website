@extends('layouts.app')
@section('title', 'Results — ' . ($exam->name))
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Examinations', 'url' => route('exams.index')], ['label' => $exam->name], ['label' => 'Results']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Results — {{ $exam->name }}</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Results & ranks">
@if($results->isEmpty())<x-sos-empty-state icon="file-text" title="No results yet" description="Enter marks and publish the exam to compute totals, grades and ranks." />@else
<x-sos-table :headers="['Rank', 'Student', 'Total', 'Percentage', 'Grade', 'GPA', 'Status', '']">
@foreach($results as $r)<tr><td>{{ $r->rank ?? '—' }}</td><td>{{ $r->student?->fullName() ?? '—' }}</td><td>{{ $r->total_marks }} / {{ $r->max_marks }}</td><td>{{ $r->percentage }}%</td><td>{{ $r->grade }}</td><td>{{ $r->gpa ?? '—' }}</td><td>{{ ucfirst($r->status) }}</td>
<td class="text-end"><a href="{{ route('exams.report-card', [$exam, $r->student]) }}" class="sos-btn sos-btn-secondary sos-btn-sm">Report card</a></td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$results" /></div>@endif</x-sos-card>
@endsection
