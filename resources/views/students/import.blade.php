@extends('layouts.app')
@section('title', 'Bulk import students')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Students', 'url' => route('students.index')], ['label' => 'Bulk import']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Bulk import students</h1><p class="sos-page-subtitle">Upload an Excel (.xlsx) or CSV file. Rows with errors are skipped and listed; duplicates are never imported twice.</p></div>
<x-sos-button href="{{ route('students.template') }}" variant="secondary" icon="download">Download template</x-sos-button></div>
<x-sos-card title="Import file">
    <p class="text-muted small">Required columns: <code>first_name</code>, <code>date_of_birth</code> (YYYY-MM-DD), <code>class_name</code>. Optional: <code>last_name</code>, <code>gender</code>, <code>section_name</code>, <code>phone</code>, <code>email</code>, <code>admission_date</code>. Class names must already exist (e.g. <code>Class 1</code>).</p>
    <form action="{{ route('students.import.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <x-sos-input label="Excel / CSV file (max 5 MB)" name="file" type="file" required />
        <x-sos-button type="submit" variant="primary" icon="upload">Import students</x-sos-button>
    </form>
</x-sos-card>
@endsection
