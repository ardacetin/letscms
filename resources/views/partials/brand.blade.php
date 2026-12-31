@if ($logo = $settings->imageAsArray('logo', 'default', ['h' => 96]))
    <img src="{{ $logo['src'] }}" alt="{{ $settings->name }}" width="{{ $logo['width'] }}" height="{{ $logo['height'] }}" class="h-9 w-auto lg:h-11">
@else
    <span class="font-display text-2xl font-extrabold">{{ $settings->name }}</span>
@endif
