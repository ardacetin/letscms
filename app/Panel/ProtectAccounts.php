<?php

namespace App\Panel;

use A17\Twill\Models\User;
use App\Enums\PanelAction;
use App\Enums\PanelArea;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Hesapların iki kuralı: rolü ve durumu yalnızca yönetici değiştirir; paneli yönetebilecek
 * son hesap silinemez, kapatılamaz, rolü düşürülemez.
 */
class ProtectAccounts
{
    private const ROLES = ['SUPERADMIN', 'ADMIN'];

    public function updating(User $user): void
    {
        $actor = Auth::guard('twill_users')->user();
        // Kaydedilen nesne oturumdaki kullanıcının kendisi olabilir; yetkiye kayıtlı rolüyle bakılır.
        $actor = $actor === null ? null : (clone $actor)->setRawAttributes($actor->getRawOriginal(), true);

        // Kendi profilini kaydeden kullanıcının isteğindeki rol, nereden gelirse gelsin yok sayılır.
        if ($actor !== null && ! app(PanelAccess::class)->allows($actor, PanelArea::Administration, PanelAction::Edit)) {
            foreach (['role', 'role_id', 'published'] as $field) {
                $user->isDirty($field) && $user->setAttribute($field, $user->getOriginal($field));
            }
        }

        if ($this->manages($user->getOriginal('role'), $user->getOriginal('published')) && ! $this->manages($user->role, $user->published)) {
            $this->ensureAnother([$user->id]);
        }
    }

    public function deleting(User $user): void
    {
        if ($this->manages($user->role, $user->published)) {
            $this->ensureAnother([$user->id]);
        }
    }

    /** @param list<int> $ids bu hesaplar kapansa da paneli yönetecek biri kalmalı */
    public function ensureAnother(array $ids): void
    {
        $exists = User::query()->whereKeyNot($ids)->whereIn('role', self::ROLES)->where('published', true)
            ->whereNotNull('registered_at')->lockForUpdate()->exists();

        if (! $exists) {
            throw ValidationException::withMessages(['role' => __('Bu, paneli yönetebilen son hesap. Önce başka bir yönetici ekleyin.')]);
        }
    }

    private function manages(mixed $role, mixed $published): bool
    {
        return in_array($role, self::ROLES, true) && (bool) $published;
    }
}
