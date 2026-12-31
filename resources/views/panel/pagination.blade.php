@if ($paginator->hasPages())
    <nav class="pnl-actions" aria-label="{{ __('Sayfalar') }}">
        @if (! $paginator->onFirstPage())<a class="pnl-button" href="{{ $paginator->previousPageUrl() }}">{{ __('Daha yeni') }}</a>@endif
        @if ($paginator->hasMorePages())<a class="pnl-button" href="{{ $paginator->nextPageUrl() }}">{{ __('Daha eski') }}</a>@endif
    </nav>
@endif
