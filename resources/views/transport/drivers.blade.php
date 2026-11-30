@extends('layouts.app')
@section('title', 'Drivers')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Transport', 'url' => route('transport.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Drivers</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Add driver">
@can('transport.create')<form method="POST" action="{{ route('transport.drivers.store') }}" class="row g-2">@csrf
<div class="col-md-3"><input name="name" class="sos-input" placeholder="Driver name" required></div>
<div class="col-md-3"><input name="license_no" class="sos-input" placeholder="Licence no." required></div>
<div class="col-md-2"><input name="phone" class="sos-input" placeholder="Phone"></div>
<div class="col-md-2"><input name="license_expiry" type="date" class="sos-input"></div>
<div class="col-md-2"><x-sos-button type="submit" variant="primary">Add driver</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Drivers">
@if($drivers->isEmpty())<x-sos-empty-state icon="user" title="No drivers" description="Drivers carry licence numbers and expiry dates." />@else
<x-sos-table :headers="['Name', 'Licence no.', 'Licence expiry', 'Phone', 'Status']">
@foreach($drivers as $d)<tr><td>{{ $d->name }}</td><td>{{ $d->license_no }}</td><td>{{ $d->license_expiry?->format('d M Y') ?? '—' }}</td><td>{{ $d->phone ?? '—' }}</td><td>{{ ucfirst($d->status) }}</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$drivers" /></div>@endif</x-sos-card>
@endsection
