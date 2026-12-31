<?php

namespace App\Settings\Sections;

use App\Enums\PanelArea;
use App\Models\ApiKey;
use App\Settings\Field;
use App\Settings\Section;

class ApiAccess extends Section
{
    public function key(): string
    {
        return 'api';
    }

    public function title(): string
    {
        return 'API ve MCP erişimi';
    }

    /** Anahtar açmak başkasına yetki vermektir; kullanıcı yönetimiyle aynı yetkiyi ister. */
    public function area(): PanelArea
    {
        return PanelArea::Administration;
    }

    public function menuArea(): PanelArea
    {
        return PanelArea::Integrations;
    }

    public function description(): string
    {
        return 'Başka yazılımların siteye anahtarla bağlanması. Anahtarlar "API anahtarları" ekranında açılır ve iptal edilir. Kapatınca anahtarlar silinmez, çalışmaz.';
    }

    protected function groups(): array
    {
        return [
            'Bağlantı' => [
                Field::toggle('api_enabled', 'API açık')->siteOnly()
                    ->note('Adres: '.url('api/v1').'. Kapalıyken adres 404 verir.'),
                Field::toggle('mcp_enabled', 'MCP açık (yapay zekâ araçları)')->siteOnly()
                    ->note('Adres: '.url('api/mcp').'. Claude Code, Cursor ve VS Code gibi araçlar aynı anahtarla bağlanır.'),
                Field::number('rate', 'Bir anahtarın dakikadaki istek sınırı', 10, 600)->default(60),
            ],
        ];
    }

    public function notices(array $content, callable $all): array
    {
        return ($content['api_enabled'] || $content['mcp_enabled']) && ApiKey::query()->usable()->doesntExist()
            ? ['Henüz geçerli anahtar yok. Bağlanmak için "API anahtarları" ekranından bir anahtar açın.'] : [];
    }
}
