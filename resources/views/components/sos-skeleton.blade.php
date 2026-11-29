@props(['lines' => 3, 'height' => '1rem'])
<div {{ $attributes->merge(['class' => 'd-flex flex-column gap-2']) }} aria-hidden="true">
    @for($i = 0; $i < $lines; $i++)
        <div class="sos-skeleton" style="height: {{ $height }}; width: {{ $i === $lines - 1 ? '60%' : '100%' }}"></div>
    @endfor
</div>
