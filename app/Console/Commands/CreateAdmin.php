<?php

namespace App\Console\Commands;

use App\Install\AdminAccount;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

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

        $validator = Validator::make($data, AdminAccount::rules());

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->components->error($message);
            }

            return self::FAILURE;
        }

        AdminAccount::create($data['name'], $data['email'], $data['password']);

        $this->components->info('Yönetici oluşturuldu. Panel: '.url(config('twill.admin_app_path')));

        return self::SUCCESS;
    }
}
