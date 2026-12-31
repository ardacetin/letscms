@extends('panel.layout', ['title' => __('Geçmiş'), 'lead' => __('Kimin ne zaman neyi değiştirdiği. Parola gibi gizli değerler kayda girmez. Sürüm farkları ve geri alma, ilgili bölümün yayın ekranındadır.')])

@section('panel')
    <section class="pnl-section" aria-labelledby="ayarlar">
        <h2 id="ayarlar">{{ __('Ayarlar') }}</h2>
        <form method="get" class="pnl-form">
            <label for="bolum">{{ __('Bölüm') }}</label>
            <select id="bolum" name="bolum">
                <option value="">{{ __('Tümü') }}</option>
                @foreach ($titles as $key => $title)<option value="{{ $key }}" @selected($key === $chosen)>{{ $title }}</option>@endforeach
            </select>
            <button class="pnl-button">{{ __('Göster') }}</button>
        </form>
        @if ($chosen !== '')<p><a href="{{ route('twill.ayar.yayin', $chosen) }}">{{ __(':section sürümleri', ['section' => $titles[$chosen]]) }}</a></p>@endif
        @include('panel.log')
        {{ $log->links('panel.pagination') }}
    </section>
    <section class="pnl-section" aria-labelledby="icerikler">
        <h2 id="icerikler">{{ __('İçerik') }}</h2>
        <ul class="pnl-log">
            @forelse ($activities as $entry)
                <li>
                    <time datetime="{{ $entry->created_at?->toIso8601String() }}">{{ App\Support\SiteTime::local($entry->created_at)?->translatedFormat('j F H:i') }}</time>
                    <span><strong>{{ $entry->causer?->name ?? __('Sistem') }}</strong> {{ $types[$entry->subject_type] }} "{{ $entry->subject?->title ?? $entry->subject?->from ?? __('silinmiş kayıt') }}" {{ $events[$entry->description] ?? $entry->description }}</span>
                </li>
            @empty
                <li>{{ __('Henüz kayıt yok.') }}</li>
            @endforelse
        </ul>
        {{ $activities->links('panel.pagination') }}
    </section>
@endsection
