<?php

namespace App\Console\Commands;

use A17\Twill\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/** Parola argüman olarak alınmaz; komut geçmişinde veya süreç listesinde görünmez. */
class CreateAdmin extends Command
{
    protected $signature = 'site:admin';

    protected $description = 'Panel için bir süper yönetici oluşturur (parola gizli sorulur)';

    public function handle(): int
    {
        $data = [
            'name' => trim((string) $this->ask('Ad soyad')),
            'email' => mb_strtolower(trim((string) $this->ask('E-posta'))),
            'password' => (string) $this->secret('Parola (en az 12 karakter, harf ve rakam)', false),
            'password_confirmation' => (string) $this->secret('Parola (tekrar)', false),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:'.(new User)->getTable().',email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->components->error($message);
            }

            return self::FAILURE;
        }

        $user = new User;
        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => 'SUPERADMIN',
            'language' => config('twill.locale'),
            'published' => true,
        ]);
        $user->registered_at = now();
        $user->password = Hash::make($data['password']);
        $user->save();

        $this->components->info('Yönetici oluşturuldu. Panel: '.url(config('twill.admin_app_path')));

        return self::SUCCESS;
    }
}
