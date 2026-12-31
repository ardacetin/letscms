<?php

namespace App\Enums;

enum PanelAction: string
{
    case View = 'gor';
    case Edit = 'duzenle';
    case Publish = 'yayimla';
    case Restore = 'geri-al';

    public function label(): string
    {
        return match ($this) {
            self::View => 'Görme',
            self::Edit => 'Düzenleme (taslak)',
            self::Publish => 'Yayımlama',
            self::Restore => 'Geri alma',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return array_column(array_map(fn (self $action) => [$action->value, $action->label()], self::cases()), 1, 0);
    }
}
