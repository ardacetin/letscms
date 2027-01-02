<?php

namespace App\View\Components\Twill\Blocks;

use A17\Twill\Services\Forms\Fields\Checkbox;
use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Fields\Select;
use A17\Twill\Services\Forms\Form;
use A17\Twill\Services\Forms\Option;
use A17\Twill\Services\Forms\Options;
use App\Entries\EntryCard;
use App\Entries\Types;
use App\Models\Entry;
use App\Models\Type;
use App\Support\SiteUrls;
use App\View\Components\Twill\BlockComponent;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;

/** Panelden tanımlanan içerik türünün kayıtları: ana sayfada son projeler, hakkımızda sayfasında ekip gibi. */
class Entries extends BlockComponent
{
    public const MAX = 48;

    public static function getBlockTitle(): string
    {
        return __('İçerik listesi');
    }

    public static function getBlockIcon(): string
    {
        return 'b-list';
    }

    public static function getBlockTitleField(): ?string
    {
        return 'title';
    }

    public function getForm(): Form
    {
        $types = app(Types::class);
        $categories = $types->all()->flatMap(fn (Type $type) => array_map(fn (int $id, string $name) => Option::make($type->id.'-'.$id, $type->title.': '.$name), array_keys($types->termChoices($type->id)), $types->termChoices($type->id)));

        return Form::make([
            Select::make()->name('content_type')->label(__('İçerik türü'))->note(__('Seçilmezse bölüm sitede görünmez. Türler İçerik ve menüler > İçerik türleri ekranında tanımlanır.'))
                ->options(Options::make($types->all()->map(fn (Type $type) => Option::make((string) $type->id, (string) $type->title))->values()->all())),
            Input::make()->name('title')->label(__('Bölüm başlığı'))->maxLength(120)->translatable(),
            Select::make()->name('category')->label(__('Kategori'))->note(__('Seçtiğiniz türe ait olmayan kategori dikkate alınmaz.'))
                ->options(Options::make([Option::make('', __('Bütün kategoriler')), ...$categories]))->default(''),
            Select::make()->name('layout')->label(__('Dizilim'))
                ->options(Options::make([Option::make('', __('Türün kendi dizilimi')), ...array_map(fn (string $id, string $name) => Option::make($id, __($name)), array_keys(Type::LAYOUTS), Type::LAYOUTS)]))->default(''),
            Input::make()->name('count')->label(__('Gösterilecek kayıt sayısı'))->type('number')->min(1)->max(self::MAX)->default(6),
            Checkbox::make()->name('all_link')->label(__('Bütün listeye giden bağlantıyı göster'))->default(true),
            ...static::sectionFields(),
        ]);
    }

    public function getValidationRules(): array
    {
        return [
            ...static::sectionRules(),
            'content_type' => ['nullable', Rule::in(app(Types::class)->all()->keys()->map(strval(...))->all())],
            'layout' => ['nullable', Rule::in(array_keys(Type::LAYOUTS))],
            'count' => ['nullable', 'integer', 'between:1,'.self::MAX],
        ];
    }

    public function render(): View
    {
        $type = app(Types::class)->find((int) $this->input('content_type'));
        [$of, $category] = array_map(intval(...), explode('-', (string) $this->input('category'), 2) + [0, 0]);

        $entries = ! $type?->published ? [] : Entry::query()->publicListing($type)
            ->when($of === $type->id && $category > 0, fn ($query) => $query->whereJsonContains('terms', $category))
            ->limit(min(self::MAX, max(1, (int) ($this->input('count') ?: 6))))->get();

        return view('blocks.entries', [
            'section' => $this->section(),
            'title' => $this->text('title'),
            'cards' => $type === null ? [] : EntryCard::list($entries, $type),
            'layout' => $this->input('layout') ?: $type?->option('layout'),
            'all' => $type !== null && ($this->input('all_link') ?? true) ? app(SiteUrls::class)->type($type, app()->getLocale()) : null,
        ]);
    }
}
