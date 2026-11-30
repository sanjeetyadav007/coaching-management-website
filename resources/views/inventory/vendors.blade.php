@extends('layouts.app')
@section('title', 'Vendors')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Inventory', 'url' => route('inventory.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Vendors</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Add vendor">
@can('inventory.create')<form method="POST" action="{{ route('inventory.vendors.store') }}" class="row g-2">@csrf
<div class="col-md-3"><input name="name" class="sos-input" placeholder="Vendor name" required></div>
<div class="col-md-3"><input name="contact_person" class="sos-input" placeholder="Contact person"></div>
<div class="col-md-2"><input name="phone" class="sos-input" placeholder="Phone"></div>
<div class="col-md-2"><input name="email" type="email" class="sos-input" placeholder="Email"></div>
<div class="col-md-2"><x-sos-button type="submit" variant="primary">Add vendor</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Vendors">
@if($vendors->isEmpty())<x-sos-empty-state icon="store" title="No vendors" description="Vendors supply stock through purchase orders." />@else
<x-sos-table :headers="['Vendor', 'Contact', 'Phone', 'Email', 'GSTIN']">
@foreach($vendors as $v)<tr><td>{{ $v->name }}</td><td>{{ $v->contact_person ?? '—' }}</td><td>{{ $v->phone ?? '—' }}</td><td>{{ $v->email ?? '—' }}</td><td>{{ $v->gstin ?? '—' }}</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$vendors" /></div>@endif</x-sos-card>
@endsection
