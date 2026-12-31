<?php

// Kurulum ekranındaki alanlar.
return [
    'fields' => [
        'site_name' => 'Site name',
        'name' => 'Full name',
        'email' => 'Email',
        'password' => 'Password',
        'password_confirmation' => 'Password (again)',
        'database_password' => 'Database password',
    ],

    'hints' => [
        'site_name' => 'You can change it later in the panel.',
        'email' => 'You sign in to the panel with this address.',
        'password' => 'At least 12 characters, with letters and numbers.',
    ],

    'mismatch' => 'The database password does not match DB_PASSWORD in the .env file.',
    'limited' => 'Too many wrong attempts. Try again in :minutes minutes.',
];
