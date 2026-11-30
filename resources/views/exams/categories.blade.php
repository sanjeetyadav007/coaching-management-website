@extends('layouts.app')
@section('title', 'Exam Categories')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Examinations', 'url' => route('exams.index')], ['label' => 'Categories']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Exam Categories</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Add category">
@can('exams.create')<form method="POST" action="{{ route('exams.categories.store') }}" class="row g-2">@csrf
<div class="col-md-4"><input name="name" class="sos-input" placeholder="Name (e.g. Half-Yearly)" required></div>
<div class="col-md-3"><input name="code" class="sos-input" placeholder="Code (e.g. HY)" required></div>
<div class="col-md-3"><input name="description" class="sos-input" placeholder="Description"></div>
<div class="col-md-2"><x-sos-button type="submit" variant="primary">Add</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Categories">
@if($categories->isEmpty())<x-sos-empty-state icon="file-text" title="No categories yet" description="Unit tests, monthly tests, half-yearly, annual and practical exams are seeded by default." />@else
<x-sos-table :headers="['Name', 'Code', 'Description']">
@foreach($categories as $c)<tr><td>{{ $c->name }}</td><td>{{ $c->code }}</td><td>{{ $c->description ?? '—' }}</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$categories" /></div>@endif</x-sos-card>
@endsection
