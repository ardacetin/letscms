{{-- Politika sayfasındaki tablo. Panelde yazılan çerez envanterinden üretilir. --}}
@php $columns = __('site.consent.columns'); @endphp
<h2 class="text-heading font-bold">{{ __('site.cookie_table') }}</h2>
@foreach ($categories as $category)
    <section class="mt-10" aria-labelledby="tablo-{{ $category['slug'] }}">
        <h3 id="tablo-{{ $category['slug'] }}" class="text-xl font-bold">{{ $category['name'] }}</h3>
        <p class="mt-2 max-w-prose text-muted">{{ $category['text'] }}</p>
        @if ($category['inventory'] !== [])
            <div class="mt-4 overflow-x-auto" role="region" aria-labelledby="tablo-{{ $category['slug'] }}" tabindex="0">
                <table class="w-full min-w-3xl text-left text-[.9375rem]">
                    <thead><tr>@foreach ($columns as $label)<th scope="col" class="border-b-2 border-ink py-2 pr-4">{{ $label }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach ($category['inventory'] as $row)
                            <tr>@foreach (array_keys($columns) as $name)<td class="border-b border-line py-2.5 pr-4 align-top wrap-anywhere">{{ $row[$name] !== '' ? $row[$name] : '-' }}</td>@endforeach</tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endforeach
