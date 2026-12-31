@php $cover = $item->picture('cover', [640, 1024, 1600]); @endphp
<header class="wrap pt-12 lg:pt-20">
    @if ($parents = $item->openAncestors(app()->getLocale()))
        <nav aria-label="{{ __('site.breadcrumb') }}" class="mb-6">
            <ol class="flex flex-wrap gap-x-2 gap-y-1 text-muted">
                @foreach ($parents as $parent)
                    <li class="min-w-0"><a href="{{ app(App\Support\SiteUrls::class)->page($parent, app()->getLocale()) }}" class="underline underline-offset-4 hover:text-ink">{{ $parent->title }}</a><span aria-hidden="true" class="ml-2">/</span></li>
                @endforeach
                <li class="min-w-0" aria-current="page">{{ $item->title }}</li>
            </ol>
        </nav>
    @endif
    <div class="grid gap-6 lg:grid-cols-[3fr_2fr] lg:items-end lg:gap-16">
        <h1 class="text-title font-bold">{{ $item->title }}</h1>
        @if ($item->summary)
            <p class="max-w-prose text-lead text-muted">{{ $item->summary }}</p>
        @endif
    </div>
    @if ($cover)
        <div class="mt-10 lg:mt-14"><x-picture :image="$cover" sizes="(min-width: 80rem) 76rem, 92vw" eager class="aspect-video" /></div>
    @endif
</header>
