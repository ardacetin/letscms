<footer class="overflow-hidden bg-brand text-on-brand">
    <div class="wrap pt-section">
        <div class="grid gap-x-grid gap-y-12 lg:grid-cols-[2fr_1fr_1fr]">
            <div>
                @if ($site->text('signature') !== '')
                    <p class="type-heading max-w-[18ch]">{{ $site->text('signature') }}</p>
                @endif
                @if ($site->email !== '')
                    <p class="mt-6"><a class="text-lead font-semibold break-all underline decoration-accent decoration-[3px] underline-offset-8" href="mailto:{{ $site->email }}">{{ $site->email }}</a></p>
                @endif
                @if ($site->phone !== '')
                    <p class="mt-2"><a class="text-link text-lead" href="{{ $site->phoneHref() }}"><bdi dir="ltr">{{ $site->phone }}</bdi></a></p>
                @endif
            </div>
            <x-ui.link-list :items="$site->footerMenu" :label="__('site.footer_navigation')" />
            <x-ui.link-list :items="$site->social" :label="__('site.footer.social')" />
        </div>
    </div>
    <p class="fit mt-section px-gutter pb-6" style="--chars: {{ max(6, mb_strlen($site->name)) }}; --fit-max: 40rem"><span class="text-accent">{{ $site->name }}</span></p>
</footer>
