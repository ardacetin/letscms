<?php

namespace App\View\Components\Twill;

use A17\Twill\Services\Forms\Fields\Browser;
use A17\Twill\Services\Forms\Fields\Checkbox;
use A17\Twill\Services\Forms\Fields\Color;
use A17\Twill\Services\Forms\Fields\Files;
use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Fields\Select;
use A17\Twill\Services\Forms\Option;
use A17\Twill\Services\Forms\Options;
use A17\Twill\View\Components\Blocks\TwillBlockComponent;
use App\Design\Family;
use App\Design\SiteDesign;
use App\Models\Page;
use App\Support\Contrast;
use App\Support\Document;
use App\Support\ExternalUrl;
use App\Support\Picture;
use App\Support\SiteUrls;
use Closure;

/**
 * Site bloklarının ortak bağlantı, görsel ve görünüm seçimi davranışı.
 *
 * Bloklar görünüme yalnızca hazır veri gönderir. Böylece aynı Blade dosyası
 * sayfada, panel önizlemesinde ve tasarım kataloğunda çalışır.
 */
abstract class BlockComponent extends TwillBlockComponent
{
    /** Açık zemindeki yazı; sitenin yazı rengi her zemin renginde okunmayabilir. */
    private const DARK = '#14181c';

    /** @return list<object> iç sayfa, belge veya dış adres seçilebilen bağlantı alanları */
    protected static function linkFields(?string $labelTitle = null): array
    {
        return [
            Input::make()->name('link_label')->label($labelTitle ?? __('Bağlantı metni'))->maxLength(60)->translatable(),
            Browser::make()->name('link_page')->label(__('İç sayfa'))->modules([Page::class])->max(1)
                ->note(__('Yayında olmayan sayfanın bağlantısı sitede görünmez.')),
            static::documentField('link_file', __('Belge'))->fieldNote(__('Yalnızca iç sayfa seçilmediğinde kullanılır.')),
            Input::make()->name('link_url')->label(__('Dış adres'))->placeholder('https://')
                ->note(__('Yalnızca iç sayfa ve belge seçilmediğinde kullanılır.')),
        ];
    }

    /** Belge kütüphanesinden dosya. Her dile ayrı dosya verilebilir; boş dilde ana dildeki kullanılır. */
    protected static function documentField(string $name, string $label): Files
    {
        return Files::make()->name($name)->label($label)->itemLabel(__('belge seçin'))->max(1)->translatable()
            ->note(__('PDF, Word, Excel, PowerPoint veya OpenDocument; en fazla :size MB', ['size' => config('twill.file_library.filesize_limit')]));
    }

    /** Görünüm seçimi: yalnızca bu sitede izin verilenler, Türkçe adlarıyla. */
    protected static function designField(Family $family, string $note): Select
    {
        $design = app(SiteDesign::class);

        return Select::make()->name('design')->label(__('Görünüm'))->note($note)
            ->options(Options::make(collect($design->choices($family))
                ->map(fn (string $name, string $id) => Option::make($id, $name))->values()->all()))
            ->default(SiteDesign::SITE_DEFAULT);
    }

    /** Boş değer sitenin varsayılanıdır; diğer her değer izin listesinde olmalıdır. */
    protected static function designRule(Family $family): array
    {
        return ['design' => ['nullable', function (string $attribute, mixed $value, Closure $fail) use ($family) {
            if ($value !== SiteDesign::SITE_DEFAULT && ! in_array($value, app(SiteDesign::class)->allowed($family), true)) {
                $fail(__('Seçilen görünüm bu sitede kullanılamıyor. Listeden başka bir görünüm seçin.'));
            }
        }]];
    }

    /**
     * Alanı yalnızca verilen görünümlerde açar. "keepAlive" olmadan Twill, görünüm
     * değişince gizlenen alanın değerini siler; metin ve görseller kaybolur.
     *
     * @template T of object
     *
     * @param  T  $field
     * @param  list<string>  $designs
     * @return T
     */
    protected static function onlyFor(object $field, array $designs): object
    {
        return $field->connectedTo('design', $designs, ['keepAlive' => true]);
    }

    protected static function linkRules(): array
    {
        return ['link_url' => ['nullable', 'string', 'max:500', function (string $attribute, mixed $value, Closure $fail) {
            if (ExternalUrl::clean($value) === null) {
                $fail(__('Dış adres https:// ile başlamalı.'));
            }
        }]];
    }

    /** @return array{label: string, url: string}|null Hedef yayında değilse null. */
    public static function linkFor($block): ?array
    {
        $label = trim((string) $block->translatedInput('link_label'));

        if ($page = $block->getFirstRelated('link_page')) {
            $locale = app()->getLocale();
            $url = $page->published && $page->hasActiveTranslation($locale)
                ? app(SiteUrls::class)->page($page, $locale)
                : null;
        } else {
            $url = Document::for($block, 'link_file')['url'] ?? ExternalUrl::clean($block->input('link_url'));
        }

        return $label === '' || $url === null ? null : compact('label', 'url');
    }

    /** Adresin kendisi yazılan bağlantı; tekrarlı satırlarda sayfa seçimi gerektirmez. */
    protected static function addressField(string $label, ?string $note = null): Input
    {
        return Input::make()->name('link_url')->label($label)->placeholder('/iletisim')->maxLength(500)->translatable()
            ->note($note ?? __('Bu siteden /iletisim gibi, başka siteden https:// ile başlayan bir adres.'));
    }

    /** @return array<string, list<mixed>> çevrilen adres alanının kuralı */
    protected static function addressRules(): array
    {
        return ['link_url' => ['nullable', 'string', 'max:500', function (string $attribute, mixed $value, Closure $fail) {
            if (filled($value) && ExternalUrl::orLocal($value) === null) {
                $fail(__('Adres "/" veya https:// ile başlamalı.'));
            }
        }]];
    }

    /** Tekrarlı satırın metni ve yazılan adresi. @return array{label: string, url: string}|null */
    protected static function addressFor($block): ?array
    {
        $label = trim((string) $block->translatedInput('link_label'));
        $url = ExternalUrl::orLocal($block->translatedInput('link_url'));

        return $url === null ? null : compact('label', 'url');
    }

    /** Bölümün zemini ve üstündeki bölüme uzaklığı. @return list<object> */
    protected static function sectionFields(): array
    {
        return [
            Select::make()->name('ground')->label(__('Bölüm zemini'))->default('')->options(Options::make([
                Option::make('', __('Yok')), Option::make('tint', __('Açık bant')), Option::make('brand', __('Marka rengi')),
                Option::make('accent', __('Vurgu rengi')), Option::make('custom', __('Başka renk')),
            ])),
            Color::make()->name('ground_color')->label(__('Zemin rengi'))->note(__('Yazının rengi okunacak biçimde kendiliğinden seçilir.'))
                ->connectedTo('ground', 'custom', ['keepAlive' => true]),
            Checkbox::make()->name('attached')->label(__('Üstteki bölüme yakın dursun')),
            ...(count(getLocales()) < 2 ? [] : [Select::make()->name('only_locale')->label(__('Görüneceği dil'))->default('')
                ->note(__('Görselin veya videonun her dilde ayrı olduğu sayfalarda kullanılır.'))->options(Options::make([
                    Option::make('', __('Bütün diller')), ...array_map(fn (string $code) => Option::make($code, trans('site.language_name', [], $code)), getLocales()),
                ]))]),
        ];
    }

    /** @return array<string, list<mixed>> */
    protected static function sectionRules(): array
    {
        return ['ground' => ['nullable', 'in:tint,brand,accent,custom'], 'ground_color' => ['nullable', 'regex:/^#[0-9a-f]{6}$/i']];
    }

    /** @return array{ground: string, color: ?string, ink: ?string, attached: bool, hidden: bool} x-ui.section için */
    protected function section(): array
    {
        $ground = (string) $this->input('ground');
        $own = $ground === 'custom' ? static::colors((string) $this->input('ground_color')) : null;
        $locale = (string) $this->input('only_locale');

        return [
            'ground' => $own || in_array($ground, ['tint', 'brand', 'accent'], true) ? $ground : '',
            'color' => $own['color'] ?? null,
            'ink' => $own['ink'] ?? null,
            'attached' => (bool) $this->input('attached'),
            'hidden' => in_array($locale, getLocales(), true) && $locale !== app()->getLocale(),
        ];
    }

    /** Panelden yazılan zemin ve üzerinde okunan yazı rengi. @return array{color: string, ink: string}|null */
    protected static function colors(string $color): ?array
    {
        // Orta tonlarda koyu yazı 4,5 oranına yetmeyebilir; siyah ile beyazdan biri her renkte yeter.
        return preg_match('/^#[0-9a-f]{6}$/i', $color) !== 1 ? null : ['color' => strtolower($color),
            'ink' => array_find([self::DARK, '#ffffff'], fn (string $ink) => Contrast::ratio($color, $ink) >= 4.5) ?? '#000000'];
    }

    /** Ana sayfayı açan blok sayfanın h1 başlığını taşır, diğerleri h2 olur. */
    protected function headingTag(): string
    {
        $page = $this->renderData->model;

        return $page instanceof Page && $page->headingComesFromFirstBlock() && $this->block->position <= 1
            ? 'h1'
            : 'h2';
    }

    protected function text(string $field): string
    {
        return trim((string) $this->block->translatedInput($field));
    }

    protected function link(): ?array
    {
        return static::linkFor($this->block);
    }

    protected function picture(string $role, string $crop = 'default', array $widths = [480, 800, 1200]): ?array
    {
        return Picture::for($this->block, $role, $widths, $crop);
    }
}
