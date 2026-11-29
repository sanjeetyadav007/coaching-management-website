@extends('layouts.app')
@section('title', 'Subject Group')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Subject Group']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Subject Group</h1><p class="sos-page-subtitle">Create or edit a subject group.</p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Subject group">
<form method="POST" action="{{ $group->exists ? route('academics.groups.update', $group) : route('academics.groups.store') }}">@csrf @if($group->exists) @method('PUT') @endif
<div class="row g-3"><div class="col-md-6"><label class="form-label">Name *</label><input name="name" value="{{ old('name', $group->name) }}" class="sos-input" required maxlength="255"></div>
<div class="col-md-6"><label class="form-label">Description</label><input name="description" value="{{ old('description', $group->description) }}" class="sos-input" maxlength="1000"></div></div>
<div class="mt-3"><x-sos-button type="submit" variant="primary">Save group</x-sos-button> <a href="{{ route('academics.groups') }}" class="sos-btn sos-btn-secondary">Cancel</a></div></form></x-sos-card>
@endsection
