@extends('panel.layout', ['title' => $section->title().': yayın', 'lead' => null])

@section('panel')
    @php $key = $section->key(); $keep = collect($together)->map(fn ($other) => ['birlikte[]', $other]); @endphp
    <p class="pnl-actions">
        @if ($can['duzenle'])<a class="pnl-button" href="{{ route('twill.ayar.edit', $key) }}">Ayarları düzenle</a>@endif
        <a class="pnl-button" href="{{ route('twill.onizleme.cerceve') }}" target="_blank" rel="noopener">{{ $changes === [] ? 'Siteyi önizle' : 'Taslağı önizle' }}</a>
        @if ($can['duzenle'])
            <button class="pnl-button" form="varsayilan">Varsayılanları taslağa al</button>
            @if ($changes !== [])<button class="pnl-button pnl-button--quiet" form="taslak-sil">Taslağı sil</button>@endif
        @endif
    </p>

    @if ($changes === [])
        <p class="pnl-note">Yayımlanmayı bekleyen değişiklik yok. {{ $version > 0 ? $version.'. sürüm yayında.' : '' }}</p>
    @else
        <section class="pnl-section" aria-labelledby="ozet">
            <h2 id="ozet">Yayımlandığında değişecekler</h2>
            @include('panel.changes')
        </section>

        @if ($problems !== [])
            <section class="pnl-section" aria-labelledby="sorun">
                <h2 id="sorun">Yayımlamadan önce düzeltin</h2>
                <ul class="pnl-problems">
                    @foreach ($problems as $index => $problem)
                        <li>
                            <span>{{ $problem->message }}</span>
                            @if ($problem->fix !== [] && $can['duzenle'])
                                <form method="post" action="{{ route('twill.ayar.duzelt', [$key, $index]) }}">
                                    @csrf
                                    @foreach ($together as $other)<input type="hidden" name="birlikte[]" value="{{ $other }}">@endforeach
                                    <button class="pnl-button">{{ $problem->fixLabel }}</button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @foreach ($notices as $notice)<p class="pnl-note pnl-note--warn">{{ $notice }}</p>@endforeach

        @if ($can['yayimla'])
            <section class="pnl-section" aria-labelledby="yayimla">
                <h2 id="yayimla">Yayımla</h2>
                @if ($others !== [])
                    <form method="get" action="{{ route('twill.ayar.yayin', $key) }}" class="pnl-form">
                        <fieldset>
                            <legend>Bu bölümlerin taslakları da bekliyor. Birlikte yayımlamak istediklerinizi seçin.</legend>
                            @foreach ($others as $other => $name)
                                <label class="pnl-check"><input type="checkbox" name="birlikte[]" value="{{ $other }}" @checked(in_array($other, $together, true))> {{ $name }}</label>
                            @endforeach
                        </fieldset>
                        <button class="pnl-button">Seçime göre denetle</button>
                    </form>
                @endif
                <form method="post" action="{{ route('twill.ayar.yayimla', $key).$token }}" class="pnl-form">
                    @csrf
                    @foreach ($together as $other)<input type="hidden" name="birlikte[]" value="{{ $other }}">@endforeach
                    <label for="not">Sürüm notu <span class="pnl-muted">(isteğe bağlı)</span></label>
                    <input id="not" name="not" maxlength="200" value="{{ old('not') }}">
                    <button class="pnl-button pnl-button--main" @disabled($problems !== [])>{{ $together === [] ? 'Yayımla' : count($together) + 1 .' bölümü birlikte yayımla' }}</button>
                </form>
            </section>
        @else
            <p class="pnl-note">Bu bölümü yayımlama yetkiniz yok. Taslağınız kayıtlı; yetkili bir kullanıcı yayımlayabilir.</p>
        @endif
    @endif

    @if ($can['duzenle'])@includeIf('panel.test.'.$key)@endif

    <section class="pnl-section" aria-labelledby="surumler">
        <h2 id="surumler">Sürümler</h2>
        <table class="pnl-table">
            <thead><tr><th scope="col">Sürüm</th><th scope="col">Yayımlayan</th><th scope="col">Zaman</th><th scope="col">Değişen</th><th scope="col"><span class="pnl-hidden">İşlem</span></th></tr></thead>
            <tbody>
                @foreach ($versions as $row)
                    <tr>
                        <th scope="row">{{ $row->number }}{{ $row->number === $version ? ' (yayında)' : '' }}</th>
                        <td data-label="Yayımlayan">{{ $row->user_name }}</td>
                        <td data-label="Zaman">{{ App\Support\SiteTime::local($row->created_at)?->translatedFormat('j F Y H:i') }}</td>
                        <td data-label="Değişen">{{ $row->note ?: collect($row->changes)->pluck('label')->take(4)->implode(', ').(count($row->changes) > 4 ? ' ve '.(count($row->changes) - 4).' ayar daha' : '') }}</td>
                        <td>@if ($row->number !== $version)<a href="{{ route('twill.ayar.surum', [$key, $row->number]) }}">Karşılaştır</a>@endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $versions->links('panel.pagination') }}
    </section>

    <section class="pnl-section" aria-labelledby="kayit">
        <h2 id="kayit">Son işlemler</h2>
        @include('panel.log', ['log' => $log, 'titles' => null])
    </section>

    <form id="varsayilan" method="post" action="{{ route('twill.ayar.varsayilan', $key) }}">@csrf</form>
    <form id="taslak-sil" method="post" action="{{ route('twill.ayar.taslak-sil', $key) }}">@csrf</form>
@endsection
