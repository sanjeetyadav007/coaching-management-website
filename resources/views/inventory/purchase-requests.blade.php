@extends('layouts.app')
@section('title', 'Purchase Requests')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Inventory', 'url' => route('inventory.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Purchase Requests</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="New purchase request">
@can('inventory.create')<form method="POST" action="{{ route('inventory.purchase-requests.store') }}" class="row g-2">@csrf
<div class="col-md-4"><select name="inventory_item_id" class="sos-input" required><option value="">Item</option>@foreach($items as $i)<option value="{{ $i->id }}">{{ $i->name }} (stock {{ $i->stock_qty }})</option>@endforeach</select></div>
<div class="col-md-2"><input name="quantity" type="number" step="0.01" min="0.01" class="sos-input" placeholder="Quantity" required></div>
<div class="col-md-4"><input name="reason" class="sos-input" placeholder="Reason"></div>
<div class="col-md-2"><x-sos-button type="submit" variant="primary">Raise request</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Requests">
@if($requests->isEmpty())<x-sos-empty-state icon="file-text" title="No purchase requests" description="Requests go through approval before becoming purchase orders." />@else
<x-sos-table :headers="['Item', 'Quantity', 'Reason', 'Status', '']">
@foreach($requests as $r)<tr><td>{{ $r->item?->name ?? '—' }}</td><td>{{ $r->quantity }}</td><td>{{ $r->reason ?? '—' }}</td><td>{{ ucfirst($r->status) }}</td>
<td class="text-end">@can('inventory.edit')@if($r->status === 'pending')<form method="POST" action="{{ route('inventory.purchase-requests.review', $r) }}" class="d-inline">@csrf<input type="hidden" name="status" value="approved"><button class="sos-btn sos-btn-primary sos-btn-sm" type="submit">Approve</button></form>
<form method="POST" action="{{ route('inventory.purchase-requests.review', $r) }}" class="d-inline">@csrf<input type="hidden" name="status" value="rejected"><button class="sos-btn sos-btn-secondary sos-btn-sm" type="submit">Reject</button></form>@endif @endcan</td></tr>@endforeach
</x-sos-table><div class="mt-3"><x-sos-pagination :paginator="$requests" /></div>@endif</x-sos-card>
@endsection
