@php $service = $hero->search; @endphp
<section class="hero bg-brand text-on-brand">
    <div class="wrap max-w-5xl py-section">
        <x-ui.heading :as="$hero->tag" size="type-title">{{ $hero->title }}</x-ui.heading>
        @if ($hero->text !== '')
            <p class="mt-5 max-w-[56ch] text-lead">{{ $hero->text }}</p>
        @endif
        @if ($service)
            <x-ui.search :$service id="acilis-arama" large class="mt-10" />
        @endif
        @if ($hero->links)
            <nav aria-label="{{ __('site.search.popular') }}" class="mt-10">
                <p class="font-semibold">{{ __('site.search.popular') }}</p>
                <ul class="mt-3 {{ $service ? 'flex flex-wrap gap-x-7 gap-y-1' : 'grid border-t border-current/40 sm:grid-cols-2 sm:gap-x-grid' }}">
                    @foreach ($hero->links as $link)
                        <li class="{{ $service ? '' : 'border-b border-current/40' }}"><a href="{{ $link['url'] }}" class="{{ $service ? 'inline-block py-2 underline decoration-accent decoration-2 underline-offset-6' : 'type-small block py-5 text-2xl no-underline hover:underline' }}">{{ $link['label'] }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif
    </div>
</section>
