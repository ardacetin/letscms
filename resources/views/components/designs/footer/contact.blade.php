{{-- E-posta ve telefon başlık boyunda durur; adres ve bağlantılar altta tek sırada toplanır. --}}
<footer class="bg-brand text-on-brand">
    <div class="wrap py-14 lg:py-20">
        <p class="font-display text-xl font-bold">{{ $site->name }}</p>
        @if ($site->email !== '' || $site->phone !== '')
            <address class="type-heading mt-6 grid justify-items-start gap-2 not-italic lg:mt-8">
                @if ($site->email !== '')
                    <a class="text-[clamp(1.375rem,6.2cqi,1em)] wrap-anywhere underline decoration-accent decoration-[.09em] underline-offset-[.18em] hover:decoration-current" href="mailto:{{ $site->email }}">{{ $site->email }}</a>
                @endif
                @if ($site->phone !== '')
                    <a class="no-underline hover:underline" href="{{ $site->phoneHref() }}"><bdi dir="ltr">{{ $site->phone }}</bdi></a>
                @endif
            </address>
        @endif
        <div class="mt-12 grid gap-x-10 gap-y-8 border-t border-current/40 pt-8 md:grid-cols-[2fr_1fr_1fr] lg:mt-16">
            <p class="max-w-sm whitespace-pre-line">{{ $site->address }}</p>
            <x-ui.link-list :items="$site->footerMenu" :label="__('site.footer_navigation')" />
            <x-ui.link-list :items="$site->social" :label="__('site.footer.social')" />
        </div>
    </div>
</footer>
