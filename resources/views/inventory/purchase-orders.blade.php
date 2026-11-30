@extends('layouts.app')
@section('title', 'Purchase Orders')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Inventory', 'url' => route('inventory.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Purchase Orders</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="New purchase order">
@can('inventory.create')<form method="POST" action="{{ route('inventory.purchase-orders.store') }}" class="row g-2">@csrf
<div class="col-md-3"><select name="vendor_id" class="sos-input" required><option value="">Vendor</option>@foreach($vendors as $v)<option value="{{ $v->id }}">{{ $v->name }}</option>@endforeach</select></div>
<div class="col-md-3"><input name="order_date" type="date" class="sos-input" value="{{ now()->toDateString() }}" required></div>
<div class="col-md-3"><select name="items[0][inventory_item_id]" class="sos-input" required><option value="">Item</option>@foreach($items as $i)<option value="{{ $i->id }}">{{ $i->name }}</option>@endforeach</select></div>
<div class="col-md-1"><input name="items[0][quantity]" type="number" step="0.01" min="0.01" class="sos-input" placeholder="Qty" required></div>
<div class="col-md-1"><input name="items[0][unit_price_paise]" type="number" min="0" class="sos-input" placeholder="Price" required></div>
<div class="col-md-1"><x-sos-button type="submit" variant="primary">Create</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Purchase orders">
@if($orders->isEmpty())<x-sos-empty-state icon="file-text" title="No purchase orders" description="Orders raise stock on goods receipt." />@else
<x-sos-table :headers="['PO no.', 'Vendor', 'Order date', 'Total', 'Status', 'Items', '']">
@foreach($orders as $o)<tr><td>{{ $o->po_number }}</td><td>{{ $o->vendor?->name ?? '—' }}</td><td>{{ $o->order_date->format('d M Y') }}</td><td>{{ \App\Support\Money::format((int)$o->total_paise) }}</td><td>{{ ucfirst($o->status) }}</td><td>@foreach($o->items as $li){{ $li->item?->name }} × {{ $li->quantity }}<br>@endforeach</td>
<td class="text-end">@can('inventory.edit')@if($o->status === 'draft')<form method="POST" action="{{ route('inventory.purchase-orders.status', $o) }}" class="d-inline">@csrf<input type="hidden" name="status" value="sent"><button class="sos-btn sos-btn-secondary sos-btn-sm" type="submit">Mark sent</button></form>@endif
@if(in_array($o->status, ['draft', 'sent']))<form method="POST" action="{{ route('inventory.purchase-orders.receive', $o) }}" class="d-inline">@csrf<button class="sos-btn sos-btn-primary sos-btn-sm" type="submit">Receive goods</button></form>@endif @endcan</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$orders" /></div>@endif</x-sos-card>
@endsection
