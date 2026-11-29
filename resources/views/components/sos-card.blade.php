@props(['title' => null, 'subtitle' => null])
<div {{ $attributes->merge(['class' => 'sos-card']) }}>
    @if($title || isset($header))
        <div class="sos-card-header">
            <div>
                @if($title)<h3 class="sos-card-title">{{ $title }}</h3>@endif
                @if($subtitle)<p class="sos-card-subtitle">{{ $subtitle }}</p>@endif
            </div>
            @isset($header){{ $header }}@endisset
        </div>
    @endif
    <div class="sos-card-body">{{ $slot }}</div>
    @isset($footer)
        <div class="sos-card-footer">{{ $footer }}</div>
    @endisset
</div>
