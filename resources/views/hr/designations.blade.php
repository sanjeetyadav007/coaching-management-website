@extends('layouts.app')
@section('title', 'Designations')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'HR & Payroll', 'url' => route('hr.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Designations</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Add designation">
@can('hr.create')<form method="POST" action="{{ route('hr.designations.store') }}" class="row g-2">@csrf
<div class="col-md-4"><input name="title" class="sos-input" placeholder="Title (e.g. Senior Teacher)" required></div>
<div class="col-md-3"><input name="code" class="sos-input" placeholder="Code (e.g. SR-TCH)" required></div>
<div class="col-md-3"><select name="department_id" class="sos-input"><option value="">No department</option>@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>
<div class="col-md-2"><x-sos-button type="submit" variant="primary">Add</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Designations">
@if($designations->isEmpty())<x-sos-empty-state icon="briefcase" title="No designations yet" description="Designations sit under departments and are used in recruitment and contracts." />@else
<x-sos-table :headers="['Title', 'Code', 'Department']">
@foreach($designations as $d)<tr><td>{{ $d->title }}</td><td>{{ $d->code }}</td><td>{{ $d->department?->name ?? '—' }}</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$designations" /></div>@endif</x-sos-card>
@endsection
