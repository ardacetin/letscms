{{-- Kopyalanmaya hazır bağlantı bilgisi. Anahtar yalnızca açıldığı yanıtta bulunur. --}}
@php
    $token = $plain ?? __('ANAHTARINIZ');
    $details = $mcp ? [
        ['mcp-adres', __('MCP adresi'), url('api/mcp')],
        ['mcp-claude', __('Claude Code: terminale yapıştırın'), 'claude mcp add --transport http site '.url('api/mcp').' --header "Authorization: Bearer '.$token.'"'],
        ['mcp-json', __('Cursor ve benzerleri: MCP ayar dosyasına ekleyin'), json_encode(['mcpServers' => ['site' => ['url' => url('api/mcp'), 'headers' => ['Authorization' => "Bearer $token"]]]], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)],
    ] : [];
    if ($api) {
        $details[] = ['api-adres', __('API adresi'), url('api/v1')];
        $details[] = ['api-baslik', __('Her isteğe eklenecek başlık'), "Authorization: Bearer $token"];
    }
@endphp
<div class="pnl-form">
    @foreach ($details as [$id, $label, $value])
        <label for="{{ $id }}">{{ $label }}</label>
        <textarea id="{{ $id }}" class="pnl-copy" rows="{{ min(12, substr_count($value, "\n") + (strlen($value) > 70 ? 3 : 1)) }}" readonly autocomplete="off" spellcheck="false" onfocus="this.select()">{{ $value }}</textarea>
        <button type="button" class="pnl-button" data-copy="{{ $id }}" aria-label="{{ __(':name, kopyala', ['name' => $label]) }}">{{ __('Kopyala') }}</button>
    @endforeach
    <p class="pnl-hidden" role="status" data-copied></p>
</div>
@if ($mcp)<p class="pnl-muted">{{ __('claude.ai sohbetindeki özel bağlayıcılar anahtarla değil OAuth ile bağlandığı için bu adresi kullanamaz.') }}</p>@endif
@push('extra_js')
    <script>
        document.querySelectorAll('[data-copy]').forEach((button) => button.addEventListener('click', async () => {
            const field = document.getElementById(button.dataset.copy);
            field.select();
            try { await navigator.clipboard.writeText(field.value); } catch { document.execCommand('copy'); }
            document.querySelector('[data-copied]').textContent = button.textContent = @json(__('Kopyalandı'));
            setTimeout(() => { button.textContent = @json(__('Kopyala')); }, 2000);
        }));
    </script>
@endpush
