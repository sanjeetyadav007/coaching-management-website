@props(['items' => []])
<nav aria-label="Breadcrumb" {{ $attributes }}>
    <ol class="sos-breadcrumb">
        @foreach($items as $item)
            <li>
                @if(!empty($item['url']) && !$loop->last)
                    <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                    <span class="separator" aria-hidden="true">/</span>
                @else
                    <span aria-current="page">{{ $item['label'] }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
