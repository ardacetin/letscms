<?php

namespace App\Panel;

use A17\Twill\Models\User;
use Illuminate\Validation\ValidationException;

/** Paneli yönetebilecek son hesabın silinmesini, kapatılmasını veya rolünün düşürülmesini engeller. */
class LastAdministrator
{
    private const ROLES = ['SUPERADMIN', 'ADMIN'];

    public function updating(User $user): void
    {
        if ($this->manages($user->getOriginal('role'), $user->getOriginal('published')) && ! $this->manages($user->role, $user->published)) {
            $this->ensureAnother($user);
        }
    }

    public function deleting(User $user): void
    {
        if ($this->manages($user->role, $user->published)) {
            $this->ensureAnother($user);
        }
    }

    private function manages(mixed $role, mixed $published): bool
    {
        return in_array($role, self::ROLES, true) && (bool) $published;
    }

    private function ensureAnother(User $user): void
    {
        $exists = User::query()->whereKeyNot($user->id)->whereIn('role', self::ROLES)->where('published', true)
            ->whereNotNull('registered_at')->exists();

        if (! $exists) {
            throw ValidationException::withMessages(['role' => __('Bu, paneli yönetebilen son hesap. Önce başka bir yönetici ekleyin.')]);
        }
    }
}
