@props(['paginator'])
@if ($paginator->hasPages())
    <nav aria-label="{{ __('site.news.pagination') }}" class="mt-16 flex items-center justify-between gap-4 border-t border-line pt-6">
        {{-- Birinci sayfanın adresinde "page" bulunmaz. --}}
        <span>@if ($paginator->previousPageUrl())<a rel="prev" class="inline-block py-3 font-semibold underline" href="{{ $paginator->currentPage() === 2 ? preg_replace('/[?&]page=1$/', '', $paginator->url(1)) : $paginator->previousPageUrl() }}">{{ __('site.news.newer') }}</a>@endif</span>
        <span class="text-muted">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
        <span>@if ($paginator->nextPageUrl())<a rel="next" class="inline-block py-3 font-semibold underline" href="{{ $paginator->nextPageUrl() }}">{{ __('site.news.older') }}</a>@endif</span>
    </nav>
@endif
