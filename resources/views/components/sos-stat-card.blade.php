@props(['label' => '', 'value' => '0', 'icon' => 'bar-chart-3', 'sub' => null, 'href' => null])
@php
    $inner = '<div class="sos-stat-icon"><i data-lucide="' . e($icon) . '"></i></div>
    <div class="min-w-0">
        <div class="sos-stat-label">' . e($label) . '</div>
        <div class="sos-stat-value">' . e($value) . '</div>'
        . ($sub ? '<div class="sos-stat-sub">' . e($sub) . '</div>' : '') . '</div>';
@endphp
@if($href)
    <a href="{{ $href }}" class="sos-stat-card text-decoration-none" {{ $attributes }}>{!! $inner !!}</a>
@else
    <div class="sos-stat-card" {{ $attributes }}>{!! $inner !!}</div>
@endif
