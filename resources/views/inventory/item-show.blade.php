@extends('layouts.app')
@section('title', $item->name)
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Inventory', 'url' => route('inventory.index')]]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">{{ $item->name }}</h1><p class="sos-page-subtitle"></p></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<x-sos-card title="Item details"><p><strong>SKU:</strong> {{ $item->sku }} &nbsp; <strong>Category:</strong> {{ $item->category?->name ?? '—' }} &nbsp; <strong>Stock:</strong> {{ $item->stock_qty }} {{ $item->unit }} &nbsp; <strong>Reorder level:</strong> {{ $item->reorder_level }} &nbsp; <strong>Unit price:</strong> {{ \App\Support\Money::format((int)$item->unit_price_paise) }} &nbsp; <strong>Location:</strong> {{ $item->location ?? '—' }}</p></x-sos-card>
<x-sos-card title="Adjust stock">
@can('inventory.edit')<form method="POST" action="{{ route('inventory.items.adjust', $item) }}" class="row g-2">@csrf
<div class="col-md-3"><select name="type" class="sos-input"><option value="increase">Increase</option><option value="decrease">Decrease</option></select></div>
<div class="col-md-3"><input name="quantity" type="number" step="0.01" min="0.01" class="sos-input" placeholder="Quantity" required></div>
<div class="col-md-4"><input name="reason" class="sos-input" placeholder="Reason" required></div>
<div class="col-md-2"><x-sos-button type="submit" variant="secondary">Adjust</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Issue stock">
@can('inventory.edit')<form method="POST" action="{{ route('inventory.items.issue', $item) }}" class="row g-2">@csrf
<div class="col-md-3"><select name="issued_to_type" class="sos-input"><option value="student">Student</option><option value="employee">Employee</option><option value="department">Department</option></select></div>
<div class="col-md-3"><input name="issued_to_name" class="sos-input" placeholder="Issued to (name)"></div>
<div class="col-md-3"><input name="quantity" type="number" step="0.01" min="0.01" class="sos-input" placeholder="Quantity" required></div>
<div class="col-md-3"><x-sos-button type="submit" variant="secondary">Issue</x-sos-button></div></form>@endcan</x-sos-card>
<x-sos-card title="Recent adjustments">
@if($adjustments->isEmpty())<p class="text-muted">No adjustments yet.</p>@else
<x-sos-table :headers="['Type', 'Quantity', 'Reason', 'When']">
@foreach($adjustments as $a)<tr><td>{{ ucfirst($a->type) }}</td><td>{{ $a->quantity }}</td><td>{{ $a->reason }}</td><td>{{ $a->created_at->format('d M Y') }}</td></tr>@endforeach
</x-sos-table>@endif</x-sos-card>
<x-sos-card title="Recent issues">
@if($issues->isEmpty())<p class="text-muted">No issues yet.</p>@else
<x-sos-table :headers="['Issued to', 'Quantity', 'Date', 'Status', '']">
@foreach($issues as $i)<tr><td>{{ $i->issued_to_name ?? $i->issued_to_type }}</td><td>{{ $i->quantity }}</td><td>{{ $i->issue_date->format('d M Y') }}</td><td>{{ ucfirst($i->status) }}</td>
<td class="text-end">@can('inventory.edit')@if($i->status === 'issued')<form method="POST" action="{{ route('inventory.issues.return', $i) }}">@csrf<button class="sos-btn sos-btn-secondary sos-btn-sm" type="submit">Return</button></form>@endif @endcan</td></tr>@endforeach
</x-sos-table>@endif</x-sos-card>
@endsection
