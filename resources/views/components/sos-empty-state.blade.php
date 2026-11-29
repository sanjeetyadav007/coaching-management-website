@props(['icon' => 'inbox', 'title' => 'Nothing here yet', 'description' => null])
<div class="sos-empty" {{ $attributes }}>
    <div class="sos-empty-icon"><i data-lucide="{{ $icon }}"></i></div>
    <div class="sos-empty-title">{{ $title }}</div>
    @if($description)<p class="mb-3">{{ $description }}</p>@endif
    {{ $slot }}
</div>
