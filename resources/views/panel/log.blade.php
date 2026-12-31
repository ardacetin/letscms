<ul class="pnl-log">
    @forelse ($log as $entry)
        <li>
            <time datetime="{{ $entry->created_at?->toIso8601String() }}">{{ App\Support\SiteTime::local($entry->created_at)?->translatedFormat('j F H:i') }}</time>
            <span><strong>{{ $entry->user_name }}</strong>: {{ App\Models\SettingLog::ACTIONS[$entry->action] ?? $entry->action }}@if ($titles) - {{ $titles[$entry->section] ?? $entry->section }}@endif
                @if ($entry->fields)<span class="pnl-muted">({{ implode(', ', $entry->fields) }})</span>@endif</span>
        </li>
    @empty
        <li>Henüz kayıt yok.</li>
    @endforelse
</ul>
