<?php

namespace App\Console\Commands;

use A17\Twill\Models\User;
use App\Panel\TwoFactor;
use App\Settings\Publisher;
use Illuminate\Console\Command;

/** Son yönetici telefonunu ve yedek kodlarını kaybettiğinde. Parola yine sorulur. */
class ResetTwoFactor extends Command
{
    protected $signature = 'site:reset-2fa {email}';

    protected $description = 'Kullanıcının iki aşamalı girişini sıfırlar';

    public function handle(TwoFactor $twoFactor, Publisher $publisher): int
    {
        $user = User::query()->firstWhere('email', $this->argument('email'));

        if ($user === null) {
            $this->components->error('Bu e-postayla kullanıcı yok.');

            return self::FAILURE;
        }

        $twoFactor->disable($user);
        $publisher->log('giris-guvenligi', 'iki-asama-sifirla', [$user->name]);
        $this->components->info('İki aşamalı giriş sıfırlandı. Kullanıcı parolasıyla girer.');

        return self::SUCCESS;
    }
}
