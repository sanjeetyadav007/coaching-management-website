@extends('layouts.app')
@section('title', 'Inventory Stock')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Inventory', 'url' => route('inventory.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Inventory Stock</h1><p class="sos-page-subtitle">Stock, vendors, purchase requests and orders, assets.</p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
@if($lowStock->isNotEmpty())<div class="alert alert-warning"><strong>Low-stock alert:</strong> {{ $lowStock->pluck('name')->join(', ') }} {{ $lowStock->count() === 1 ? 'is' : 'are' }} at or below reorder level.</div>@endif
<x-sos-card title="Add an item">
@can('inventory.create')<form method="POST" action="{{ route('inventory.items.store') }}" class="row g-2">@csrf
<div class="col-md-3"><input name="name" class="sos-input" placeholder="Item name" required></div>
<div class="col-md-2"><input name="sku" class="sos-input" placeholder="SKU" required></div>
<div class="col-md-2"><select name="inventory_category_id" class="sos-input"><option value="">Category</option>@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
<div class="col-md-1"><input name="stock_qty" type="number" step="0.01" min="0" class="sos-input" placeholder="Stock" required></div>
<div class="col-md-2"><input name="reorder_level" type="number" step="0.01" min="0" class="sos-input" placeholder="Reorder level" required></div>
<div class="col-md-2"><x-sos-button type="submit" variant="primary">Add item</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Stock">
<form method="GET" class="row g-2 mb-3"><div class="col-md-4"><input name="search" class="sos-input" placeholder="Search name or SKU" value="{{ request('search') }}"></div>
<div class="col-md-2"><label class="form-check-label"><input type="checkbox" name="low_stock" value="1" {{ request('low_stock') ? 'checked' : '' }}> Low stock only</label></div>
<div class="col-md-2"><x-sos-button type="submit" variant="secondary">Filter</x-sos-button></div></form>
@if($items->isEmpty())<x-sos-empty-state icon="boxes" title="No inventory items" description="Add stock items with reorder levels to get low-stock alerts." />@else
<x-sos-table :headers="['Item', 'SKU', 'Category', 'Stock', 'Reorder level', 'Unit price', '']">
@foreach($items as $i)<tr><td>{{ $i->name }}</td><td>{{ $i->sku }}</td><td>{{ $i->category?->name ?? '—' }}</td><td>{{ $i->stock_qty }} {{ $i->unit }}</td><td>{{ $i->reorder_level }}</td><td>{{ \App\Support\Money::format((int)$i->unit_price_paise) }}</td>
<td class="text-end"><a href="{{ route('inventory.items.show', $i) }}" class="sos-btn sos-btn-secondary sos-btn-sm">Open</a></td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$items" /></div>@endif</x-sos-card>
@endsection
