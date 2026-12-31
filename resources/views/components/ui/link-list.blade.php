{{-- Alt bilgi bağlantıları. items: [['label' =>, 'url' =>]] veya sosyal medya için ad => adres --}}
@props(['items', 'label', 'list' => 'space-y-1'])
@if ($items)
    <nav aria-label="{{ $label }}" {{ $attributes }}>
        <ul class="{{ $list }}">
            @foreach ($items as $name => $item)
                <li><a class="text-link" @if (is_array($item)) href="{{ $item['url'] }}" @if ($item['dialog'] ?? null) data-open-dialog="{{ $item['dialog'] }}" aria-haspopup="dialog" @endif>{{ $item['label'] }} @else href="{{ $item }}" rel="noopener">{{ $name }} @endif</a></li>
            @endforeach
        </ul>
    </nav>
@endif
