<?php

namespace App\Settings\Sections;

use App\Enums\PanelArea;
use App\Settings\Field;
use App\Settings\Section;

class SignIn extends Section
{
    public function key(): string
    {
        return 'giris-guvenligi';
    }

    public function title(): string
    {
        return __('Giriş güvenliği');
    }

    public function area(): PanelArea
    {
        return PanelArea::Administration;
    }

    public function description(): string
    {
        return __('Panele girişte paroladan sonra telefondaki uygulamanın ürettiği altı haneli kod da istenebilir. Herkes kendi hesabı için Özet ekranındaki "İki aşamalı giriş" bağlantısından kurar.');
    }

    protected function places(): array
    {
        return [
            'İki aşamalı giriş' => ['panel', 'Panele girerken paroladan sonra istenen telefon kodu.'],
        ];
    }

    protected function groups(): array
    {
        return [
            'İki aşamalı giriş' => [
                Field::select('two_factor', 'Kimler için zorunlu', [
                    'istege-bagli' => 'Kimse için, isteyen kurar', 'yoneticiler' => 'Yöneticiler', 'herkes' => 'Bütün panel kullanıcıları',
                ])->siteOnly()->default('istege-bagli')
                    ->note('Zorunlu olan ve kurmamış kullanıcı, kurana kadar panelde başka ekran açamaz. Telefonunu kaybedenin girişini yönetici İki aşamalı giriş ekranından sıfırlar.'),
            ],
        ];
    }

    public function notices(array $content, callable $all): array
    {
        return $content['two_factor'] === 'istege-bagli' ? [] : [__('Yayımlanınca iki aşamalı girişi kurmamış kullanıcılar (siz de dahil) önce kurulum ekranını görür. Telefonunuz yanınızda olsun.')];
    }
}
