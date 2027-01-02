{{-- Alt menüyü açan düğme. Başlığın kendi sayfası varsa yanında yalnızca ok durur; yoksa düğme başlığın kendisidir. --}}
@props(['item'])
<summary {{ $attributes }}>
    @if ($item['url'] === null){{ $item['label'] }}@else<span class="sr-only">{{ __('site.submenu', ['label' => $item['label']]) }}</span>@endif
    <x-ui.icon name="chevron" class="size-4!" />
</summary>
