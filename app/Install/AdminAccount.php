<?php

namespace App\Install;

use A17\Twill\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/** İlk süper yönetici. Tarayıcıdan kurulum ve "site:admin" komutu aynı kuralları kullanır. */
class AdminAccount
{
    /** @return array<string, list<mixed>> */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:'.(new User)->getTable().',email'],
            'password' => ['required', 'string', 'max:200', 'confirmed', Password::defaults()],
        ];
    }

    public static function create(string $name, string $email, string $password): User
    {
        $user = new User;
        $user->fill([
            'name' => $name,
            'email' => $email,
            'role' => 'SUPERADMIN',
            'language' => config('site.panel_language'),
            'published' => true,
        ]);
        $user->registered_at = now();
        $user->password = Hash::make($password);
        $user->save();

        return $user;
    }
}
