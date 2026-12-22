@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Навигация по страницам">
        @if ($paginator->onFirstPage())
            <span class="pagination-disabled" aria-disabled="true">← Назад</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev">← Назад</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="pagination-disabled">{{ $element }}</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="pagination-current" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" aria-label="Страница {{ $page }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next">Вперёд →</a>
        @else
            <span class="pagination-disabled" aria-disabled="true">Вперёд →</span>
        @endif
    </nav>
@endif
