@extends('layouts.app')
@section('title', 'Result Corrections')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Examinations', 'url' => route('exams.index')], ['label' => 'Corrections']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Result Corrections</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Corrections">
<form method="GET" class="row g-2 mb-3"><div class="col-md-3"><select name="status" class="sos-input"><option value="">All statuses</option>@foreach(['pending','approved','rejected'] as $st)<option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>@endforeach</select></div><div class="col-md-2"><x-sos-button type="submit" variant="secondary">Filter</x-sos-button></div></form>
@if($corrections->isEmpty())<x-sos-empty-state icon="file-text" title="No corrections" description="Corrections to published results appear here for approval." />@else
<x-sos-table :headers="['Exam', 'Student', 'Subject', 'Old', 'New', 'Reason', 'Status', '']">
@foreach($corrections as $c)<tr><td>{{ $c->exam?->name ?? '—' }}</td><td>{{ $c->student?->fullName() ?? '—' }}</td><td>{{ $c->subject?->name ?? '—' }}</td><td>{{ $c->old_marks ?? '—' }}</td><td>{{ $c->new_marks }}</td><td>{{ $c->reason }}</td><td>{{ ucfirst($c->status) }}</td>
<td class="text-end">@can('exams.approve')@if($c->status === 'pending')<form method="POST" action="{{ route('exams.corrections.review', [$c->exam, $c]) }}" class="d-inline">@csrf<input type="hidden" name="approve" value="1"><button class="sos-btn sos-btn-primary sos-btn-sm" type="submit">Approve</button></form>
<form method="POST" action="{{ route('exams.corrections.review', [$c->exam, $c]) }}" class="d-inline">@csrf<input type="hidden" name="approve" value="0"><button class="sos-btn sos-btn-secondary sos-btn-sm" type="submit">Reject</button></form>@endif @endcan</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$corrections" /></div>@endif</x-sos-card>
@endsection
