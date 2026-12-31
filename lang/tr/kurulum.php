<?php

// Kurulum ekranındaki alanlar. Ekran yalnızca Türkçedir.
return [
    'fields' => [
        'site_name' => 'Site adı',
        'name' => 'Ad soyad',
        'email' => 'E-posta',
        'password' => 'Parola',
        'password_confirmation' => 'Parola (tekrar)',
        'database_password' => 'Veritabanı parolası',
    ],

    'hints' => [
        'site_name' => 'Sonra panelden değiştirilebilir.',
        'email' => 'Panele bu adresle girersiniz.',
        'password' => 'En az 12 karakter; harf ve rakam içermeli.',
    ],

    'mismatch' => 'Veritabanı parolası .env dosyasındaki DB_PASSWORD ile aynı değil.',
    'limited' => 'Çok fazla yanlış deneme yapıldı. :minutes dakika sonra yeniden deneyin.',
];
