<?php

namespace App\Settings\Sections;

use App\Enums\PanelAction;
use App\Enums\PanelArea;
use App\Enums\PanelRole;
use App\Settings\Field;
use App\Settings\Section;

class Permissions extends Section
{
    /** Panelden yetkisi ayarlanabilen roller. Süper yönetici her zaman tam yetkilidir. */
    private const ROLES = ['ADMIN', 'PUBLISHER', 'VIEWONLY'];

    public function key(): string
    {
        return 'yetkiler';
    }

    public function title(): string
    {
        return __('Roller ve yetkiler');
    }

    public function area(): PanelArea
    {
        return PanelArea::Administration;
    }

    public function description(): string
    {
        return __('Hangi rolün hangi bölümde ne yapabileceği. Denetim sunucudadır; adresi bilen yetkisiz kullanıcı da engellenir. Kullanıcı ve yetki yönetimi yalnızca yöneticidedir ve devredilemez.');
    }

    protected function groups(): array
    {
        $groups = [];

        foreach (self::ROLES as $role) {
            $groups[PanelRole::toArray()[$role]] = collect(PanelArea::cases())->filter->delegable()
                ->map(fn (PanelArea $area) => $this->field($role, $area))->values()->all();
        }

        return $groups;
    }

    private function field(string $role, PanelArea $area): Field
    {
        $all = PanelAction::options();

        // Görüntüleyici rolü Twill tarafında da yazma yetkisi taşımaz.
        $options = $role === 'VIEWONLY' ? array_intersect_key($all, ['gor' => 1]) : $all;

        return Field::choices(self::name($role, $area), $area->label(), $options)->siteOnly()->default(match (true) {
            $role === 'ADMIN' => array_keys($all),
            $area === PanelArea::Content => array_keys($options),
            default => [],
        });
    }

    public static function name(string $role, PanelArea $area): string
    {
        return strtolower($role).'_'.$area->value;
    }
}
