<?php

namespace App\Enums;

enum ArticleType: string
{
    case News = 'news';
    case Announcement = 'announcement';

    /** Panelde görünen ad. */
    public function label(): string
    {
        return match ($this) {
            self::News => __('Haber'),
            self::Announcement => __('Duyuru'),
        };
    }

    /** Sitede, içerik dilinde görünen ad. */
    public function publicLabel(): string
    {
        return __('site.article_types.'.$this->value);
    }
}
