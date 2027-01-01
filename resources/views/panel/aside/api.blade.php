@php $live = app(App\Settings\Settings::class)->live('api'); @endphp
@if ($live['mcp_enabled'] || $live['api_enabled'])
    <p><strong>{{ __('Bağlantı bilgileri') }}</strong></p>
    @if ($live['mcp_enabled'])<p>{{ __('MCP adresi:') }} {{ url('api/mcp') }}</p>@endif
    @if ($live['api_enabled'])<p>{{ __('API adresi:') }} {{ url('api/v1') }}</p>@endif
    <p><a href="{{ route('twill.api-anahtarlari.index') }}">{{ App\Models\ApiKey::query()->usable()->exists() ? __('Anahtarları yönet veya yeni anahtar aç') : __('Anahtar aç ve bağlan') }}</a></p>
@endif
