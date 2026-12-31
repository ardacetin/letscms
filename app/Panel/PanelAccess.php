<?php

namespace App\Panel;

use A17\Twill\Models\User;
use App\Enums\PanelAction;
use App\Enums\PanelArea;
use App\Settings\Sections\Permissions;
use App\Settings\Settings;

/** Rolün bir panel bölümünde neye yetkili olduğu. Kaynağı "Roller ve yetkiler" ayarıdır. */
class PanelAccess
{
    public function __construct(private readonly Settings $settings) {}

    public function allows(User $user, PanelArea $area, PanelAction $action): bool
    {
        if (! $user->isPublished()) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        if (! $area->delegable()) {
            return $user->role === 'ADMIN';
        }

        // Taslaktaki yetki değişikliği yayımlanana kadar kimseyi etkilemez.
        $granted = $this->settings->live('yetkiler')[Permissions::name((string) $user->role, $area)] ?? [];

        // Görme yetkisi olmayan bölümde diğer yetkiler de geçersizdir.
        return in_array(PanelAction::View->value, $granted, true) && in_array($action->value, $granted, true);
    }

    public function allowsAny(User $user, PanelAction $action): bool
    {
        return collect(PanelArea::cases())->contains(fn (PanelArea $area) => $this->allows($user, $area, $action));
    }
}
