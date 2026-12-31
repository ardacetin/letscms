<footer class="bg-brand text-on-brand">
    @if ($site->newsletter)
        <section aria-labelledby="bulten-baslik" class="wrap grid gap-x-20 gap-y-10 py-section lg:grid-cols-[1fr_1fr] lg:items-end">
            <div>
                <h2 id="bulten-baslik" class="type-title">{{ __('site.newsletter.title') }}</h2>
                @if ($site->text('newsletter_text') !== '')
                    <p class="mt-5 max-w-[46ch] text-lead">{{ $site->text('newsletter_text') }}</p>
                @endif
            </div>
            <form action="{{ $site->newsletter['action'] }}" method="post">
                <x-ui.field id="bulten-eposta" :label="__('site.newsletter.email')" type="email" :name="$site->newsletter['field']" autocomplete="email" required class="border-transparent! py-4! text-lead" />
                <x-ui.button class="mt-4 w-full justify-center text-lg">{{ __('site.newsletter.submit') }}</x-ui.button>
            </form>
        </section>
    @endif
    <div class="{{ $site->newsletter ? 'border-t border-current/30' : '' }}">
        <div class="wrap grid gap-x-grid gap-y-8 py-12 sm:grid-cols-2 lg:grid-cols-4">
            <p class="type-small text-xl">{{ $site->name }}</p>
            <x-ui.link-list :items="$site->footerMenu" :label="__('site.footer_navigation')" />
            <x-ui.contact-lines :$site :address="false" />
            <x-ui.link-list :items="$site->social" :label="__('site.footer.social')" />
        </div>
    </div>
</footer>
