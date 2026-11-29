@props(['variant' => 'neutral', 'icon' => null])
<span {{ $attributes->merge(['class' => 'sos-badge sos-badge-' . $variant]) }}>
    @if($icon)<i data-lucide="{{ $icon }}" style="width:.85em;height:.85em"></i>@endif{{ $slot }}
</span>
