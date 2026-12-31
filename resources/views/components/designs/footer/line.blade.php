<footer class="border-t border-line bg-paper">
    <div class="wrap flex flex-col gap-x-10 gap-y-5 py-8 md:flex-row md:flex-wrap md:items-center">
        <p class="type-small text-lg">{{ $site->name }}</p>
        <x-ui.link-list :items="$site->footerMenu" :label="__('site.footer_navigation')" list="flex flex-wrap gap-x-6" />
        <x-ui.link-list :items="$site->social" :label="__('site.footer.social')" list="flex flex-wrap gap-x-6" class="md:ms-auto" />
    </div>
</footer>
