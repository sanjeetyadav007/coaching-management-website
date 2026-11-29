@props(['variant' => 'primary', 'size' => 'md', 'type' => 'button', 'href' => null, 'icon' => null, 'disabled' => false])
@php
    $classes = 'sos-btn sos-btn-' . $variant . ' sos-btn-' . $size;
@endphp
@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }} @if($disabled) aria-disabled="true" @endif>
        @if($icon)<i data-lucide="{{ $icon }}"></i>@endif{{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }} @disabled($disabled)>
        @if($icon)<i data-lucide="{{ $icon }}"></i>@endif{{ $slot }}
    </button>
@endif
