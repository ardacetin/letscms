<footer class="bg-brand text-on-brand {{ $site->donation ? 'mt-40 lg:mt-48' : '' }}">
    @if ($site->donation)
        {{-- Çağrı, alt bilginin üst kenarından sayfaya taşar. --}}
        <section aria-labelledby="bagis-baslik" class="wrap -translate-y-28 lg:-translate-y-36 -mb-16 lg:-mb-20">
            <div class="grid gap-8 bg-accent p-8 text-on-accent sm:p-12 lg:grid-cols-[1fr_auto] lg:items-end lg:gap-20 lg:p-16">
                <div>
                    <h2 id="bagis-baslik" class="type-title">{{ __('site.donation.title') }}</h2>
                    @if ($site->text('donation_text') !== '')
                        <p class="mt-5 max-w-[52ch] text-lead">{{ $site->text('donation_text') }}</p>
                    @endif
                </div>
                <x-ui.button :href="$site->donation['url']" tone="brand" class="justify-center px-10! py-5! text-xl">{{ __('site.donation.button') }}</x-ui.button>
            </div>
        </section>
    @endif
    <div class="wrap grid gap-x-grid gap-y-10 pb-14 md:grid-cols-[2fr_1fr_1fr] {{ $site->donation ? '' : 'pt-14' }}">
        <div>
            <p class="type-heading">{{ $site->name }}</p>
            <x-ui.contact-lines :$site class="mt-5" />
        </div>
        <x-ui.link-list :items="$site->footerMenu" :label="__('site.footer_navigation')" />
        <x-ui.link-list :items="$site->social" :label="__('site.footer.social')" />
    </div>
</footer>
