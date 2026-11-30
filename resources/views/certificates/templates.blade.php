@extends('layouts.app')
@section('title', 'Certificate Templates')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Certificates', 'url' => route('certificates.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Certificate Templates</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Save a template">
@can('certificates.manage')<form method="POST" action="{{ route('certificates.templates.store') }}">@csrf
<x-sos-select label="Type" name="type" :options="$types" required />
<x-sos-input label="Title" name="title" required />
<x-sos-input label="Body template" name="body_template" type="textarea" hint="Placeholders: {student_name}, {class}, {admission_no}, {certificate_no}, {issued_date}, {session}" required />
<x-sos-button type="submit" variant="primary">Save template</x-sos-button></form>@endcan</x-sos-card>
<x-sos-card title="Templates">
@if($templates->isEmpty())<x-sos-empty-state icon="file-text" title="No custom templates" description="Default templates are seeded for every certificate type." />@else
<x-sos-table :headers="['Type', 'Title', 'Active']">
@foreach($templates as $t)<tr><td>{{ $types[$t->type] ?? $t->type }}</td><td>{{ $t->title }}</td><td>{{ $t->is_active ? 'Yes' : 'No' }}</td></tr>@endforeach
</x-sos-table>@endif</x-sos-card>
@endsection
