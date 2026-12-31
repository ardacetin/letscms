{{-- Kategori rengiyle basılan etiket. Kategorisi olmayan haber marka rengini kullanır. --}}
@props(['item', 'solid' => false])
<span {{ $attributes->class(['tone', 'tone-'.($item->category['tone'] ?? '') => $item->category, 'inline-block text-sm font-bold', 'bg-(--tone) px-2 py-0.5 text-(--on-tone)' => $solid, 'text-(--tone)' => ! $solid]) }}>{{ $item->label() }}</span>
