@props(['tabs' => [], 'active' => null])
@php
    $active = $active ?? array_key_first($tabs);
@endphp
<div data-tabs {{ $attributes }}>
    <div class="sos-tabs" role="tablist">
        @foreach($tabs as $key => $label)
            <button type="button" class="sos-tab {{ $key === $active ? 'active' : '' }}" role="tab"
                    aria-selected="{{ $key === $active ? 'true' : 'false' }}" data-tab-target="tab-{{ $key }}">{{ $label }}</button>
        @endforeach
    </div>
    <div class="pt-3">{{ $slot }}</div>
</div>
