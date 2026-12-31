{{-- Yalnızca arama hizmeti bağlıysa çağırın ($site->search veya service "search"). --}}
@props(['service', 'id', 'placeholder' => __('site.search.placeholder'), 'large' => false, 'value' => ''])
<form action="{{ $service['action'] }}" method="get" role="search" {{ $attributes->class('flex') }}>
    <label for="{{ $id }}" class="sr-only">{{ __('site.search.label') }}</label>
    <input id="{{ $id }}" type="search" name="{{ $service['field'] }}" value="{{ $value }}" maxlength="100" required placeholder="{{ $placeholder }}"
           class="min-w-0 flex-1 rounded-s-control border border-e-0 border-muted bg-white text-ink placeholder:text-muted {{ $large ? 'px-5 py-4 text-lead lg:px-7 lg:py-6' : 'px-4 py-2.5' }}">
    <button class="flex cursor-pointer items-center gap-2 rounded-e-control bg-accent font-semibold text-on-accent hover:underline {{ $large ? 'px-6 lg:px-10' : 'px-4' }}">
        <x-ui.icon name="search" /><span class="{{ $large ? 'max-sm:sr-only' : 'sr-only' }}">{{ __('site.search.submit') }}</span>
    </button>
</form>
