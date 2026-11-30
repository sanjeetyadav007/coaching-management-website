@extends('layouts.app')
@section('title', 'Asset Register')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Inventory', 'url' => route('inventory.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Asset Register</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Register an asset">
@can('inventory.create')<form method="POST" action="{{ route('inventory.assets.store') }}" class="row g-2">@csrf
<div class="col-md-2"><input name="asset_tag" class="sos-input" placeholder="Asset tag" required></div>
<div class="col-md-3"><input name="name" class="sos-input" placeholder="Asset name" required></div>
<div class="col-md-2"><input name="category" class="sos-input" placeholder="Category"></div>
<div class="col-md-2"><input name="purchase_date" type="date" class="sos-input"></div>
<div class="col-md-2"><input name="cost_paise" type="number" min="0" class="sos-input" placeholder="Cost (paise)" required></div>
<div class="col-md-1"><x-sos-button type="submit" variant="primary">Register</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Assets">
@if($assets->isEmpty())<x-sos-empty-state icon="boxes" title="No assets registered" description="The asset register tracks allocation and maintenance." />@else
<x-sos-table :headers="['Tag', 'Asset', 'Category', 'Cost', 'Status', 'Location', '']">
@foreach($assets as $a)<tr><td>{{ $a->asset_tag }}</td><td>{{ $a->name }}</td><td>{{ $a->category ?? '—' }}</td><td>{{ \App\Support\Money::format((int)$a->cost_paise) }}</td><td>{{ ucfirst($a->status) }}</td><td>{{ $a->location ?? '—' }}</td>
<td class="text-end">@can('inventory.edit')@if($a->status === 'available')<form method="POST" action="{{ route('inventory.assets.allocate', $a) }}" class="d-inline">@csrf<input type="hidden" name="allocated_to_type" value="employee"><input name="allocated_to_name" class="sos-input d-inline-block w-auto" placeholder="Allocate to" required><button class="sos-btn sos-btn-secondary sos-btn-sm" type="submit">Allocate</button></form>@endif
@foreach($a->allocations->where('status', 'allocated') as $al)<form method="POST" action="{{ route('inventory.assets.return', $al) }}" class="d-inline">@csrf<button class="sos-btn sos-btn-secondary sos-btn-sm" type="submit">Return</button></form>@endforeach @endcan</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$assets" /></div>@endif</x-sos-card>
@endsection
