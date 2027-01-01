@extends('panel.layout', ['title' => __('Geçmiş'), 'lead' => __('Kimin ne zaman neyi değiştirdiği. Parola gibi gizli değerler kayda girmez. Sürüm farkları ve geri alma, ilgili bölümün yayın ekranındadır.')])

@section('panel')
    <form method="get" class="pnl-filter">
        <p><label for="kullanici">{{ __('Kullanıcı') }}</label>
            <select id="kullanici" name="kullanici">
                <option value="">{{ __('Tümü') }}</option>
                @foreach ($users as $user)<option value="{{ $user->id }}" @selected((string) $user->id === ($filter['kullanici'] ?? ''))>{{ $user->name }} ({{ $user->email }}){{ $user->deleted_at ? ' - '.__('silinmiş') : '' }}</option>@endforeach
                <option value="{{ $system }}" @selected($system === ($filter['kullanici'] ?? ''))>{{ __('Sistem') }}</option>
            </select></p>
        @foreach (['islem' => [__('İşlem'), $actions], 'bolum' => [__('Bölüm'), $areas]] as $name => [$label, $groups])
            <p><label for="{{ $name }}">{{ $label }}</label>
                <select id="{{ $name }}" name="{{ $name }}">
                    <option value="">{{ __('Tümü') }}</option>
                    @foreach ($groups as $kind => $options)
                        <optgroup label="{{ $kind === 'icerik' ? __('İçerik') : __('Ayarlar') }}">
                            @foreach ($options as $value => $text)<option value="{{ $kind }}:{{ $value }}" @selected("$kind:$value" === ($filter[$name] ?? ''))>{{ $text }}</option>@endforeach
                        </optgroup>
                    @endforeach
                </select></p>
        @endforeach
        <p><label for="baslangic">{{ __('Başlangıç tarihi') }}</label> <input id="baslangic" type="date" name="baslangic" value="{{ $filter['baslangic'] ?? '' }}"></p>
        <p><label for="bitis">{{ __('Bitiş tarihi') }}</label> <input id="bitis" type="date" name="bitis" value="{{ $filter['bitis'] ?? '' }}"></p>
        <div class="pnl-actions">
            <button class="pnl-button pnl-button--main">{{ __('Süz') }}</button>
            @if ($filter !== [])<a class="pnl-button" href="{{ route('twill.gecmis.index') }}">{{ __('Süzgeci temizle') }}</a>@endif
        </div>
    </form>
    @php $section = Str::startsWith($filter['bolum'] ?? '', 'ayar:') ? Str::after($filter['bolum'], ':') : null; @endphp
    @if ($section !== null && $section !== 'wordpress')<p><a href="{{ route('twill.ayar.yayin', $section) }}">{{ __(':section sürümleri', ['section' => $areas['ayar'][$section]]) }}</a></p>@endif

    @if ($entries->isEmpty())
        <p class="pnl-note">{{ $filter === [] ? __('Henüz kayıt yok.') : __('Bu seçime uyan kayıt yok.') }}</p>
    @else
        <p class="pnl-muted" role="status">{{ __(':count kayıt', ['count' => $entries->total()]) }}</p>
        <table class="pnl-table">
            <thead><tr><th scope="col">{{ __('Tarih') }}</th><th scope="col">{{ __('Kullanıcı') }}</th><th scope="col">{{ __('İşlem') }}</th><th scope="col">{{ __('Nerede') }}</th></tr></thead>
            <tbody>
                @foreach ($entries as $entry)
                    @php
                        $setting = $entry instanceof App\Models\SettingLog;
                        $user = $users[$setting ? $entry->user_id : $entry->causer_id] ?? null;
                        $name = $user?->name ?? ($setting ? __($entry->user_name) : ($entry->causer_id ? __('Silinmiş kullanıcı') : __('Sistem')));
                    @endphp
                    <tr>
                        <td data-label="{{ __('Tarih') }}"><time datetime="{{ $entry->created_at?->toIso8601String() }}">{{ App\Support\SiteTime::local($entry->created_at)?->translatedFormat('j F Y H:i') }}</time></td>
                        <td data-label="{{ __('Kullanıcı') }}"><strong>{{ $name }}</strong>@if ($user)<br><span class="pnl-muted">{{ $user->email }}</span>@endif</td>
                        @if ($setting)
                            <td data-label="{{ __('İşlem') }}">{{ $actions['ayar'][$entry->action] ?? $entry->action }}</td>
                            <td data-label="{{ __('Nerede') }}">{{ $areas['ayar'][$entry->section] ?? $entry->section }}@if ($entry->fields)<br><span class="pnl-muted">{{ implode(', ', array_map(__(...), $entry->fields)) }}</span>@endif</td>
                        @else
                            <td data-label="{{ __('İşlem') }}">{{ $actions['icerik'][$entry->description] ?? $entry->description }}</td>
                            <td data-label="{{ __('Nerede') }}">{{ $areas['icerik'][$entry->subject_type] }}<br>@if ($entry->subject)<a href="{{ route('twill.'.$entry->subject_type.'.edit', $entry->subject_id) }}">{{ $entry->subject->title ?? $entry->subject->from_path }}</a>@else<span class="pnl-muted">{{ __('silinmiş kayıt') }}</span>@endif</td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $entries->links('panel.pagination') }}
    @endif
@endsection
