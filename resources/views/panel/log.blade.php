<ul class="pnl-log">
    @forelse ($log as $entry)
        <li>
            <time datetime="{{ $entry->created_at?->toIso8601String() }}">{{ App\Support\SiteTime::local($entry->created_at)?->translatedFormat('j F H:i') }}</time>
            <span><strong>{{ __($entry->user_name) }}</strong>: {{ __(App\Models\SettingLog::ACTIONS[$entry->action] ?? $entry->action) }}@if ($titles) - {{ $titles[$entry->section] ?? $entry->section }}@endif
                @if ($entry->fields)<span class="pnl-muted">({{ implode(', ', array_map(__(...), $entry->fields)) }})</span>@endif</span>
        </li>
    @empty
        <li>{{ __('Henüz kayıt yok.') }}</li>
    @endforelse
</ul>
