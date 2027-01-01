<?php

namespace App\Tools;

use App\Models\Article;
use App\Models\Entry;
use App\Models\Page;
use App\Models\Type;
use App\Support\SiteTime;

/** Bir aracın bu sayfada, bu dilde ve şu anda görünüp görünmeyeceği. */
class ToolScope
{
    public static function shows(array $tool, Page|Article|Entry|Type|null $item, string $locale): bool
    {
        if (! $tool['enabled'] || ($tool['locales'] !== [] && ! in_array($locale, $tool['locales'], true))) {
            return false;
        }

        $now = SiteTime::now();
        [$start, $end] = [SiteTime::local($tool['starts_at']), SiteTime::local($tool['ends_at'])];

        if (($start && $start->isAfter($now)) || ($end && $end->isBefore($now))) {
            return false;
        }

        $selected = in_array(self::type($item), $tool['scope_types'], true)
            || ($item instanceof Page && in_array((string) $item->id, $tool['scope_pages'], true));

        return match ($tool['scope']) {
            'dahil' => $selected,
            'haric' => ! $selected,
            default => true,
        };
    }

    private static function type(Page|Article|Entry|Type|null $item): string
    {
        return match (true) {
            $item instanceof Page => $item->templateEnum()->value,
            $item instanceof Article => 'article',
            $item instanceof Entry => 'tur-'.$item->type_id,
            $item instanceof Type => 'tur-'.$item->id,
            default => '',
        };
    }
}
