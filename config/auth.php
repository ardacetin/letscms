<?php

use A17\Twill\Models\User;

// Sitede üye girişi yoktur; tek kullanıcı kümesi Twill panel kullanıcılarıdır.
// "twill_users" guard'ını Twill kendisi tanımlar.
return [
    'defaults' => [
        'guard' => 'web',
        'passwords' => 'twill_users',
    ],

    'guards' => [
        'web' => ['driver' => 'session', 'provider' => 'users'],
    ],

    'providers' => [
        'users' => ['driver' => 'eloquent', 'model' => User::class],
    ],

    'passwords' => [],

    'password_timeout' => 10800,
];
