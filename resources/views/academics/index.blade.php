@extends('layouts.app')
@section('title', 'Academics')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Academics']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Academics</h1><p class="sos-page-subtitle">Academic operating system — curriculum, lesson plans, diaries and calendar.</p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="row g-3 mb-3">
@foreach([['Subject groups', $counts['subject_groups'], route('academics.groups')], ['Syllabus chapters', $counts['chapters'], route('academics.syllabus')], ['Lesson plans', $counts['lesson_plans'], route('academics.lesson-plans')], ['Class diaries', $counts['diaries'], route('academics.diaries')], ['Holidays', $counts['holidays'], route('academics.calendar')], ['Learning objectives', $counts['objectives'], route('academics.objectives')]] as [$label, $n, $url])
<div class="col-md-4"><x-sos-card><div class="d-flex justify-content-between align-items-center"><div><div class="text-muted small">{{ $label }}</div><div class="h3 mb-0">{{ $n }}</div></div><a href="{{ $url }}" class="sos-btn sos-btn-secondary sos-btn-sm">Open</a></div></x-sos-card></div>
@endforeach
</div>
<div class="row g-3">
<div class="col-md-6"><x-sos-card title="Upcoming holidays">
@if($upcomingHolidays->isEmpty())<x-sos-empty-state icon="calendar" title="No upcoming holidays" description="Add holidays from the academic calendar." />@else
<x-sos-table :headers="['Holiday', 'From', 'Type']">@foreach($upcomingHolidays as $h)<tr><td>{{ $h->title }}</td><td>{{ $h->date_from->format('d M Y') }}</td><td>{{ ucfirst($h->type) }}</td></tr>@endforeach</x-sos-table>@endif</x-sos-card></div>
<div class="col-md-6"><x-sos-card title="Upcoming school events">
@if($events->isEmpty())<x-sos-empty-state icon="calendar" title="No upcoming events" description="School events are managed in Settings / Events." />@else
<x-sos-table :headers="['Event', 'Date']">@foreach($events as $e)<tr><td>{{ $e->title }}</td><td>{{ $e->event_date->format('d M Y') }}</td></tr>@endforeach</x-sos-table>@endif</x-sos-card></div>
</div>
<x-sos-card title="Recent lesson plans" class="mt-3">
@if($recentPlans->isEmpty())<x-sos-empty-state icon="book-open" title="No lesson plans yet" description="Teachers create lesson plans per class and subject." />@else
<x-sos-table :headers="['Date', 'Topic', 'Subject', 'Class', 'Status']">@foreach($recentPlans as $p)<tr><td>{{ $p->plan_date->format('d M Y') }}</td><td>{{ $p->topic }}</td><td>{{ $p->subject?->name ?? '—' }}</td><td>{{ $p->schoolClass?->name ?? '—' }}</td><td>{{ ucfirst($p->status) }}</td></tr>@endforeach</x-sos-table>@endif</x-sos-card>
@endsection
