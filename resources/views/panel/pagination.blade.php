@if ($paginator->hasPages())
    <nav class="pnl-actions" aria-label="Sayfalar">
        @if (! $paginator->onFirstPage())<a class="pnl-button" href="{{ $paginator->previousPageUrl() }}">Daha yeni</a>@endif
        @if ($paginator->hasMorePages())<a class="pnl-button" href="{{ $paginator->nextPageUrl() }}">Daha eski</a>@endif
    </nav>
@endif
