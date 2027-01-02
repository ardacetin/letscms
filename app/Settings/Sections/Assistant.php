<?php

namespace App\Settings\Sections;

use App\Assistant\Assistant as Helper;
use App\Assistant\Services\Service;
use App\Enums\PanelArea;
use App\Settings\Field;
use App\Settings\Secrets;
use App\Settings\Section;

class Assistant extends Section
{
    public function key(): string
    {
        return 'yapay-zeka';
    }

    public function title(): string
    {
        return __('Yapay zekâ');
    }

    /** Anahtarın harcaması site sahibine yazılır. */
    public function area(): PanelArea
    {
        return PanelArea::Administration;
    }

    public function description(): string
    {
        return __('Panelin metin alanlarında yazma, düzeltme, özetleme, çeviri, SEO ve alternatif metin yardımı. Kendi API anahtarınızla çalışır; ücret servisteki hesabınıza yazılır. Sonuç alana siz onaylayınca girer, siz kaydetmeden siteye yansımaz.');
    }

    protected function places(): array
    {
        return [
            'Yardımcı' => ['panel', 'Açıkken panelin metin alanlarında yazım yardımı düğmesi çıkar.'],
            'Servis' => ['panel', 'Metinleri yazan servis ve o servisteki hesabınızın anahtarı.'],
            'Yazım ve sınır' => ['panel', 'Yardımcının hangi dille yazacağı ve ayda en çok kaç kez kullanılacağı.'],
        ];
    }

    protected function groups(): array
    {
        $key = 'Şifreli saklanır ve bir daha gösterilmez. Değiştirmek için yenisini yazın, boş bırakırsanız kayıtlı değer kalır.';

        return [
            'Yardımcı' => [
                Field::toggle('enabled', 'Yapay zekâ yardımı açık')->siteOnly()
                    ->note('Kapalıyken panelde düğmesi görünmez ve hiçbir servise istek gitmez.'),
                Field::toggle('editors', 'Editörler de kullanabilsin')->default(true)
                    ->note('Kapalıysa yalnızca yönetici kullanır. Açıkken de herkes yalnızca düzenleyebildiği alanlara yazabilir.'),
            ],
            'Servis' => [
                Field::select('provider', 'Kullanılacak servis', Helper::NAMES)->siteOnly()->default('claude')
                    ->note('Yardım istenen metin ve gerekirse sayfanın geri kalanı bu servise gönderilir. Seçilmeyen servislerin bilgileri silinmez.'),
                Field::secret('claude_key', 'Claude API anahtarı')->showWhen('provider', 'claude')->placeholder('sk-ant-…')->note($key.' Anahtar, Claude Console’daki API Keys sayfasından alınır.'),
                $this->model('claude', 'Daha ucuzu: claude-sonnet-5-6, en ucuzu: claude-haiku-5-5.'),
                Field::secret('openai_key', 'ChatGPT (OpenAI) API anahtarı')->showWhen('provider', 'openai')->placeholder('sk-…')->note($key.' Anahtar, OpenAI Platform’daki API keys sayfasından alınır; ChatGPT aboneliği yerine geçmez.'),
                $this->model('openai', 'Daha ucuzu: gpt-6.1-terra, en ucuzu: gpt-6-luna.'),
                Field::secret('gemini_key', 'Gemini API anahtarı')->showWhen('provider', 'gemini')->note($key.' Anahtar, Google AI Studio’dan alınır.'),
                $this->model('gemini', 'Daha ucuzu: gemini-3.5-flash-lite.'),
            ],
            'Yazım ve sınır' => [
                Field::textarea('voice', 'Kurumun yazım dili', 1500, 5)->siteOnly()
                    ->note('Her istekte servise bildirilir. Ör. "Okura siz diye seslen. Kısa cümle kur. Kurumun adını kısaltma."'),
                Field::number('monthly_limit', 'Aylık istek sınırı', 1, 100000)->default(500)
                    ->note('Dolunca yardımcı ay sonuna kadar durur. Bir sayfanın çevirisi birkaç istek olabilir. Asıl harcama sınırını servisin kendi panelinden de koyun.'),
            ],
        ];
    }

    private function model(string $service, string $cheaper): Field
    {
        /** @var class-string<Service> $class */
        $class = Helper::SERVICES[$service];

        return Field::text($service.'_model', 'Model', 80)->siteOnly()->showWhen('provider', $service)->placeholder($class::recommended())
            ->rules('regex:/^[a-z0-9][a-z0-9.:_\-]*$/i')->note('Boşsa önerilen model kullanılır (:model). '.$cheaper, ['model' => $class::recommended()]);
    }

    /** Anahtarı olmayan yardımcı kapalı sayılır. */
    public static function ready(array $content): bool
    {
        return $content['enabled'] && Secrets::exists($content[$content['provider'].'_key']);
    }

    public function notices(array $content, callable $all): array
    {
        return $content['enabled'] && ! self::ready($content) ? [__('Yapay zekâ yardımcısı henüz çalışmıyor. Eksik: seçilen servisin API anahtarı.')] : [];
    }
}
