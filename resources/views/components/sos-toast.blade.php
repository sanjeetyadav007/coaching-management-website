@props(['type' => 'info', 'message' => null, 'delay' => 5000])
@php
    $icons = ['success' => 'check-circle-2', 'error' => 'alert-circle', 'warning' => 'alert-triangle', 'info' => 'info'];
@endphp
<div class="sos-toast sos-toast-{{ $type }}" data-toast data-toast-delay="{{ $delay }}" role="{{ $type === 'error' ? 'alert' : 'status' }}" {{ $attributes }}>
    <i data-lucide="{{ $icons[$type] ?? 'info' }}"></i>
    <span>{{ $message ?? $slot }}</span>
    <button type="button" class="sos-toast-close" data-toast-close aria-label="Dismiss">&times;</button>
</div>
