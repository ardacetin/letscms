<?php

namespace App\View\Components\Twill\Blocks;

use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Fields\Select;
use A17\Twill\Services\Forms\Form;
use A17\Twill\Services\Forms\Option;
use A17\Twill\Services\Forms\Options;
use App\Enums\ArticleType;
use App\Models\Article;
use App\View\Components\Twill\BlockComponent;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class LatestNews extends BlockComponent
{
    public const MAX = 12;

    public static function getBlockTitle(): string
    {
        return 'Son haberler';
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
            Input::make()->name('title')->label('Bölüm başlığı')->maxLength(120)->translatable(),
            Select::make()->name('article_type')->label('İçerik türü')
                ->options(Options::make([
                    Option::make('all', 'Haberler ve duyurular'),
                    ...array_map(fn (ArticleType $type) => Option::make($type->value, 'Yalnızca '.mb_strtolower($type->label())), ArticleType::cases()),
                ]))
                ->default('all'),
            Input::make()->name('count')->label('Gösterilecek kayıt sayısı')->type('number')
                ->min(1)->max(self::MAX)->default(3),
        ]);
    }

    public function getValidationRules(): array
    {
        return [
            'count' => ['nullable', 'integer', 'between:1,'.self::MAX],
            'article_type' => ['nullable', 'in:all,'.implode(',', array_column(ArticleType::cases(), 'value'))],
        ];
    }

    /** @return Collection<int, Article> */
    public function articles(): Collection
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
        return view('blocks.latest-news');
    }
}
