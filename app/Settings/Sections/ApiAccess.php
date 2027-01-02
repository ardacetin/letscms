<?php

namespace App\Settings\Sections;

use App\Enums\PanelArea;
use App\Models\ApiKey;
use App\Settings\Field;
use App\Settings\Section;
use App\Settings\Settings;

class ApiAccess extends Section
{
    public function key(): string
    {
        return 'api';
    }

    public function title(): string
    {
        return __('API ve MCP erişimi');
    }

    /** Anahtar açmak başkasına yetki vermektir; kullanıcı yönetimiyle aynı yetkiyi ister. */
    public function area(): PanelArea
    {
        return PanelArea::Administration;
    }

    public function description(): string
    {
        return __('Başka yazılımların siteye anahtarla bağlanması. Anahtarlar "API anahtarları" ekranında açılır ve iptal edilir. Kapatınca anahtarlar silinmez, çalışmaz.');
    }

    protected function places(): array
    {
        return [
            'Bağlantı' => ['yok', 'Ziyaretçi bir değişiklik görmez; yalnızca anahtar verdiğiniz yazılımlar bağlanır.'],
        ];
    }

    protected function groups(): array
    {
        return [
            'Bağlantı' => [
                Field::toggle('api_enabled', 'API açık')->siteOnly()
                    ->note('Adres: :url. Kapalıyken adres 404 verir.', ['url' => url('api/v1')]),
                Field::toggle('mcp_enabled', 'MCP açık (yapay zekâ araçları)')->siteOnly()
                    ->note('Adres: :url. Claude Code, Cursor ve VS Code gibi araçlar aynı anahtarla bağlanır.', ['url' => url('api/mcp')]),
                Field::number('rate', 'Bir anahtarın dakikadaki istek sınırı', 10, 600)->default(60),
            ],
        ];
    }

    public function notices(array $content, callable $all): array
    {
        return ($content['api_enabled'] || $content['mcp_enabled']) && ApiKey::query()->usable()->doesntExist()
            ? [__('Henüz geçerli anahtar yok. Bağlanmak için "API anahtarları" ekranından bir anahtar açın.')] : [];
    }

    public function nextScreen(): ?string
    {
        $live = app(Settings::class)->live($this->key());

        return ($live['api_enabled'] || $live['mcp_enabled']) && ApiKey::query()->usable()->doesntExist() ? route('twill.api-anahtarlari.index') : null;
    }
}
