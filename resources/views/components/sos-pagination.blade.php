@props(['paginator' => null])
@if($paginator && $paginator->hasPages())
    <nav aria-label="Pagination" {{ $attributes }}>
        <ul class="sos-pagination">
            <li class="{{ $paginator->onFirstPage() ? 'disabled' : '' }}">
                @if($paginator->onFirstPage())
                    <span aria-hidden="true">&laquo;</span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous page">&laquo;</a>
                @endif
            </li>
            @foreach($paginator->getUrlRange(1, $paginator->lastPage()) as $page => $url)
                <li class="{{ $page == $paginator->currentPage() ? 'active' : '' }}">
                    @if($page == $paginator->currentPage())
                        <span aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}">{{ $page }}</a>
                    @endif
                </li>
            @endforeach
            <li class="{{ $paginator->hasMorePages() ? '' : 'disabled' }}">
                @if($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next page">&raquo;</a>
                @else
                    <span aria-hidden="true">&raquo;</span>
                @endif
            </li>
        </ul>
    </nav>
@endif
