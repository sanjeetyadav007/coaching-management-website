@extends('layouts.app')
@section('title', 'Library Members')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Library', 'url' => route('library.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Library Members</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="New member">
@can('library.create')<form method="POST" action="{{ route('library.members.store') }}" class="row g-2">@csrf
<div class="col-md-3"><select name="member_type" class="sos-input"><option value="student">Student</option><option value="employee">Employee</option></select></div>
<div class="col-md-4"><select name="student_id" class="sos-input"><option value="">Student</option>@foreach($students as $s)<option value="{{ $s->id }}">{{ $s->fullName() }}</option>@endforeach</select></div>
<div class="col-md-3"><select name="employee_id" class="sos-input"><option value="">Employee</option>@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->fullName() }}</option>@endforeach</select></div>
<div class="col-md-2"><x-sos-button type="submit" variant="primary">Create member</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Members">
@if($members->isEmpty())<x-sos-empty-state icon="users" title="No members yet" description="Students and staff become library members here." />@else
<x-sos-table :headers="['Membership no.', 'Type', 'Name', 'Status']">
@foreach($members as $m)<tr><td>{{ $m->membership_no }}</td><td>{{ ucfirst($m->member_type) }}</td><td>{{ $m->student?->fullName() ?? $m->employee?->fullName() ?? '—' }}</td><td>{{ ucfirst($m->status) }}</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$members" /></div>@endif</x-sos-card>
@endsection
