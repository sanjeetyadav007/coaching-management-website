@extends('layouts.app')
@section('title', 'Admissions')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Admissions']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Admissions</h1><p class="sos-page-subtitle">Admission CRM — enquiry to enrolment, with a real funnel built from live counts.</p></div>
@can('admissions.create')<x-sos-button href="{{ route('admissions.create') }}" variant="primary" icon="user-plus">New enquiry / application</x-sos-button>@endcan</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<div class="row g-3 mb-3">
    @foreach($funnel as $status => $count)
    @if($status !== 'total')
    <div class="col-6 col-md-4 col-lg-2"><x-sos-stat-card label="{{ ucfirst(str_replace('_', ' ', $status)) }}" :value="$count" /></div>
    @endif
    @endforeach
</div>
<x-sos-card title="Applications ({{ $funnel['total'] ?? 0 }} total)">
<form method="GET" class="row g-2 mb-3">
    <div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="sos-input" placeholder="Search name / application no."></div>
    <div class="col-md-3"><select name="status" class="sos-select"><option value="">All statuses</option>@foreach(\App\Models\Admission::STATUSES as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst(str_replace('_', ' ', $s)) }}</option>@endforeach</select></div>
    <div class="col-md-3 d-flex gap-2"><x-sos-button type="submit" variant="secondary">Filter</x-sos-button><a href="{{ route('admissions.index') }}" class="sos-btn sos-btn-secondary sos-btn-md">Clear</a></div>
</form>
@if($admissions->isEmpty())
    <x-sos-empty-state icon="inbox" title="No applications yet" description="Register the first enquiry or application." />
@else
    <x-sos-table :headers="['Application No.', 'Applicant', 'Class', 'Status', 'Applied', '']">
        @foreach($admissions as $a)
        <tr>
            <td>{{ $a->application_no }}</td>
            <td>{{ $a->fullName() }}</td>
            <td>{{ $a->schoolClass?->name ?? '—' }}</td>
            <td><x-sos-badge variant="{{ in_array($a->status, ['approved', 'enrolled']) ? 'success' : ($a->status === 'rejected' ? 'danger' : 'neutral') }}">{{ ucfirst(str_replace('_', ' ', $a->status)) }}</x-sos-badge></td>
            <td>{{ $a->created_at->format('d M Y') }}</td>
            <td class="text-end"><a href="{{ route('admissions.show', $a) }}" class="sos-btn sos-btn-secondary sos-btn-sm">View</a></td>
        </tr>
        @endforeach
    </x-sos-table>
    <div class="mt-3"><x-sos-pagination :paginator="$admissions" /></div>
@endif
</x-sos-card>
@endsection
