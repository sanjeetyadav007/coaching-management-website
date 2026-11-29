@props(['action' => null, 'method' => 'GET'])
<form action="{{ $action }}" method="{{ $method }}" {{ $attributes->merge(['class' => 'sos-filter-bar']) }}>
    {{ $slot }}
</form>
