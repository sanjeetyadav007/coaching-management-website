@extends('layouts.app')
@section('title', $class->name)
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Classes', 'url' => route('classes.index')], ['label' => $class->name]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">{{ $class->name }}</h1><p class="sos-page-subtitle">Session {{ $class->academicSession?->name ?? '—' }} · Capacity {{ $class->capacity }} · {{ $class->students->count() }} students · {{ $class->sections->count() }} sections</p></div>
<div class="d-flex gap-2">@can('classes.edit')<a href="{{ route('classes.edit', $class) }}" class="sos-btn sos-btn-secondary sos-btn-md">Edit class</a><a href="{{ route('sections.create', $class) }}" class="sos-btn sos-btn-primary sos-btn-md">New section</a>@endcan</div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="row g-3">
<div class="col-12 col-lg-6"><x-sos-card title="Sections">
    @if($class->sections->isEmpty())
        <x-sos-empty-state icon="layout-grid" title="No sections yet" description="Add section A, B, … with a class teacher and room." />
    @else
    <x-sos-table :headers="['Section', 'Capacity', 'Students', 'Class teacher', 'Room', '']">
        @foreach($class->sections as $section)
        <tr>
            <td>{{ $section->name }}</td>
            <td>{{ $section->capacity }}</td>
            <td>{{ $section->students->count() }}</td>
            <td>{{ $section->classTeacherEmployee?->fullName() ?? $section->classTeacher?->name ?? '—' }}</td>
            <td>{{ $section->room_no ?? '—' }}</td>
            <td class="text-end">@can('classes.edit')<a href="{{ route('sections.edit', [$class, $section]) }}" class="sos-btn sos-btn-secondary sos-btn-sm">Edit</a>@endcan</td>
        </tr>
        @endforeach
    </x-sos-table>
    @endif
</x-sos-card></div>
<div class="col-12 col-lg-6"><x-sos-card title="Subject allocation">
    @can('classes.edit')
    <form action="{{ route('classes.subjects.store', $class) }}" method="POST" class="row g-2 mb-3">@csrf
        <div class="col-6"><select name="subject_id" class="sos-select" required><option value="">Allocate subject…</option>@foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }} ({{ $s->code }})</option>@endforeach</select></div>
        <div class="col-3"><select name="teacher_user_id" class="sos-select"><option value="">Teacher (optional)</option>@foreach(\App\Models\User::where('school_id', $class->school_id)->orderBy('name')->get() as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select></div>
        <div class="col-3"><x-sos-button type="submit" variant="primary" size="sm">Allocate</x-sos-button></div>
    </form>
    @endcan
    @if($class->subjects->isEmpty())
        <x-sos-empty-state icon="book-open" title="No subjects allocated" description="Allocate subjects to this class." />
    @else
    <x-sos-table :headers="['Subject', 'Code', 'Teacher', '']">
        @foreach($class->subjects as $subject)
        <tr><td>{{ $subject->name }}</td><td>{{ $subject->code }}</td><td>{{ \App\Models\User::find($subject->pivot->teacher_user_id)?->name ?? '—' }}</td>
        <td class="text-end">@can('classes.edit')<form action="{{ route('classes.subjects.destroy', [$class, $subject]) }}" method="POST" class="d-inline" onsubmit="return confirm('Remove this subject?')">@csrf @method('DELETE')<x-sos-button type="submit" variant="secondary" size="sm">Remove</x-sos-button></form>@endcan</td></tr>
        @endforeach
    </x-sos-table>
    @endif
</x-sos-card></div>
<div class="col-12"><x-sos-card title="Class list ({{ $class->students->count() }} students)">
    @if($class->students->isEmpty())
        <x-sos-empty-state icon="users" title="No students in this class yet" description="Students appear here once registered or transferred in." />
    @else
    <x-sos-table :headers="['Admission No.', 'Student', 'Section', 'Status']">
        @foreach($class->students as $s)<tr><td>{{ $s->admission_no }}</td><td><a href="{{ route('students.show', $s) }}">{{ $s->fullName() }}</a></td><td>{{ $s->section?->name ?? '—' }}</td><td>{{ ucfirst($s->status) }}</td></tr>@endforeach
    </x-sos-table>
    @endif
</x-sos-card></div>
</div>
@endsection
