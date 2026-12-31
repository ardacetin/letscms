@extends('panel.layout', [
    'title' => __(':section: :version. sürüm', ['section' => $section->title(), 'version' => $version->number]),
    'lead' => __(':user tarafından :date tarihinde yayımlandı.', ['user' => __($version->user_name ?? __('Sistem')), 'date' => App\Support\SiteTime::local($version->created_at)?->translatedFormat('j F Y H:i')]).($version->note ? ' '.__('Not: :note', ['note' => __($version->note)]) : ''),
])

@section('panel')
    @if ($changes === [])
        <p class="pnl-note">{{ __('Bu sürüm, yayındaki :version. sürümle aynı.', ['version' => $live]) }}</p>
    @else
        @include('panel.changes', ['from' => __('Şimdi yayında'), 'to' => __(':version. sürümde', ['version' => $version->number])])
        @if ($can)
            <form method="post" action="{{ route('twill.ayar.geri-al', [$section->key(), $version->number]).$token }}" class="pnl-actions">
                @csrf
                <button class="pnl-button pnl-button--main">{{ __('Bu sürümü taslağa al') }}</button>
                <span class="pnl-muted">{{ __('Site, taslağı yayımlayana kadar değişmez. Silinen parolalar geri gelmez.') }}</span>
            </form>
        @endif
    @endif
    <p><a href="{{ route('twill.ayar.yayin', $section->key()) }}">{{ __('Yayın ekranına dön') }}</a></p>
@endsection
