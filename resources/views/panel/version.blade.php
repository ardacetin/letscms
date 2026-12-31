@extends('panel.layout', [
    'title' => $section->title().': '.$version->number.'. sürüm',
    'lead' => ($version->user_name ?? 'Sistem').' tarafından '.App\Support\SiteTime::local($version->created_at)?->translatedFormat('j F Y H:i').' tarihinde yayımlandı.'.($version->note ? ' Not: '.$version->note : ''),
])

@section('panel')
    @if ($changes === [])
        <p class="pnl-note">Bu sürüm, yayındaki {{ $live }}. sürümle aynı.</p>
    @else
        @include('panel.changes', ['from' => 'Şimdi yayında', 'to' => $version->number.'. sürümde'])
        @if ($can)
            <form method="post" action="{{ route('twill.ayar.geri-al', [$section->key(), $version->number]) }}" class="pnl-actions">
                @csrf
                <button class="pnl-button pnl-button--main">Bu sürümü taslağa al</button>
                <span class="pnl-muted">Site, taslağı yayımlayana kadar değişmez. Silinen parolalar geri gelmez.</span>
            </form>
        @endif
    @endif
    <p><a href="{{ route('twill.ayar.yayin', $section->key()) }}">Yayın ekranına dön</a></p>
@endsection
