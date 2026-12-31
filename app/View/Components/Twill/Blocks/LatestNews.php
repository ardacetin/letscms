<?php

namespace App\View\Components\Twill\Blocks;

use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Fields\Select;
use A17\Twill\Services\Forms\Form;
use A17\Twill\Services\Forms\Option;
use A17\Twill\Services\Forms\Options;
use App\Design\Data\NewsItem;
use App\Design\Family;
use App\Design\SiteDesign;
use App\Enums\ArticleType;
use App\Models\Article;
use App\Support\SiteUrls;
use App\View\Components\Twill\BlockComponent;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class LatestNews extends BlockComponent
{
    public const MAX = 12;

    public static function getBlockTitle(): string
    {
        return __('Son haberler');
    }

    public static function getBlockIcon(): string
    {
        return 'b-activity';
    }

    public static function getBlockTitleField(): ?string
    {
        return 'title';
    }

    public function getForm(): Form
    {
        return Form::make([
            static::designField(Family::Card, __('Haberlerin nasıl dizileceğini belirler.')),
            Input::make()->name('title')->label(__('Bölüm başlığı'))->maxLength(120)->translatable(),
            Select::make()->name('article_type')->label(__('İçerik türü'))
                ->options(Options::make([
                    Option::make('all', __('Haberler ve duyurular')),
                    ...array_map(fn (ArticleType $type) => Option::make($type->value, __('Yalnızca :type', ['type' => mb_strtolower($type->label())])), ArticleType::cases()),
                ]))
                ->default('all'),
            Input::make()->name('count')->label(__('Gösterilecek kayıt sayısı'))->type('number')
                ->min(1)->max(self::MAX)->default(3),
        ]);
    }

    public function getValidationRules(): array
    {
        return [
            ...static::designRule(Family::Card),
            'count' => ['nullable', 'integer', 'between:1,'.self::MAX],
            'article_type' => ['nullable', 'in:all,'.implode(',', array_column(ArticleType::cases(), 'value'))],
        ];
    }

    /** @return Collection<int, Article> */
    private function articles(): Collection
    {
        $type = ArticleType::tryFrom((string) $this->input('article_type'));

        return Article::query()
            ->publicListing()
            ->when($type, fn ($query) => $query->where('type', $type->value))
            ->limit(min(self::MAX, max(1, (int) ($this->input('count') ?: 3))))
            ->get();
    }

    public function render(): View
    {
        return view('blocks.latest-news', [
            'title' => $this->text('title'),
            'articles' => NewsItem::list($this->articles()),
            'newsUrl' => app(SiteUrls::class)->newsIndex(app()->getLocale()),
            'design' => app(SiteDesign::class)->view(Family::Card, $this->input('design')),
        ]);
    }
}
