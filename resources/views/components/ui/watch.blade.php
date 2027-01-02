@props(['video', 'picture' => null])
{{-- YouTube servisi açık değilken video gömülmez; kutu videoyu yeni sekmede açar. --}}
<a class="watch group" href="https://www.youtube.com/watch?v={{ $video }}" target="_blank" rel="noopener noreferrer">
    @if ($picture)<x-picture :image="array_replace($picture, ['alt' => ''])" sizes="(min-width: 64rem) 46vw, 92vw" />@endif
    <span class="watch-note">
        <svg viewBox="0 0 48 48" aria-hidden="true"><circle cx="24" cy="24" r="24" fill="currentColor"/><path d="M19 15.5v17l14-8.5z" fill="var(--color-on-accent)"/></svg>
        <span>{{ __('site.consent.blocked.watch') }}</span>
    </span>
</a>
