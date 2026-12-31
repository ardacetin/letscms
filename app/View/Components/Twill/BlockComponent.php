<?php

namespace App\View\Components\Twill;

use A17\Twill\Services\Forms\Fields\Browser;
use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\View\Components\Blocks\TwillBlockComponent;
use App\Models\Page;
use App\Support\ExternalUrl;
use App\Support\Picture;
use App\Support\SiteUrls;
use Closure;

/** Site bloklarının ortak bağlantı ve görsel davranışı. */
abstract class BlockComponent extends TwillBlockComponent
{
    /** @return list<object> iç sayfa veya dış adres seçilebilen bağlantı alanları */
    protected static function linkFields(string $labelTitle = 'Bağlantı metni'): array
    {
        return [
            Input::make()->name('link_label')->label($labelTitle)->maxLength(60)->translatable(),
            Browser::make()->name('link_page')->label('İç sayfa')->modules([Page::class])->max(1)
                ->note('Yayında olmayan sayfanın bağlantısı sitede görünmez.'),
            Input::make()->name('link_url')->label('Dış adres')->placeholder('https://')
                ->note('Yalnızca iç sayfa seçilmediğinde kullanılır.'),
        ];
    }

    protected static function linkRules(): array
    {
        return ['link_url' => ['nullable', 'string', 'max:500', function (string $attribute, mixed $value, Closure $fail) {
            if (ExternalUrl::clean($value) === null) {
                $fail('Dış adres https:// ile başlamalı.');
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
            $url = ExternalUrl::clean($block->input('link_url'));
        }

        return $label === '' || $url === null ? null : compact('label', 'url');
    }

    /** Ana sayfayı açan blok sayfanın h1 başlığını taşır, diğerleri h2 olur. */
    public function headingTag(): string
    {
        $page = $this->renderData->model;

        return $page instanceof Page && $page->headingComesFromFirstBlock() && $this->block->position <= 1
            ? 'h1'
            : 'h2';
    }

    public function text(string $field): string
    {
        return trim((string) $this->block->translatedInput($field));
    }

    public function link(): ?array
    {
        return static::linkFor($this->block);
    }

    public function picture(string $role): ?array
    {
        return Picture::for($this->block, $role);
    }
}
