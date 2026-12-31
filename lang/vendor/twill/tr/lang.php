<?php

/*
 * Twill'in Türkçe panel çevirisinde eksik kalan metinler. Paketin kendi
 * çevirisiyle birleşir; burada olmayan anahtarlar vendor'dan gelir.
 */
return [
    'auth' => [
        'auth-causer' => 'Oturum işlemleri',
    ],
    'dashboard' => [
        'activities' => [
            'login' => 'Oturum açıldı',
            'logout' => 'Oturum kapatıldı',
            'duplicated' => 'Kopyalandı',
        ],
    ],
    'fields' => [
        'block-editor' => [
            'select-existing' => 'Var olanı seç',
        ],
    ],
    'form' => [
        'options' => 'Seçenekler',
    ],
    'listing' => [
        'filter' => [
            'no' => 'Hayır',
            'yes' => 'Evet',
            'not-set' => 'Değeri yok',
        ],
        'filters' => [
            'all-label' => 'Tümü: :label',
        ],
    ],
    'nav' => [
        'profile' => 'Profil',
    ],
    'publisher' => [
        'scheduled' => 'Zamanlandı',
        'expired' => 'Süresi doldu',
        'unsaved-changes' => 'Kaydedilmemiş değişiklikler var',
        'draft-revision' => 'Taslak sürüm olarak kaydet',
        'draft-revision-close' => 'Taslak sürüm olarak kaydet ve kapat',
        'draft-revision-new' => 'Taslak sürüm olarak kaydet ve yeni oluştur',
        'draft-revisions-available' => 'İçeriğin yayımlanan sürümünü görüyorsunuz. Daha yeni taslak sürümler var.',
        'editing-draft-revision' => 'İçeriğin taslak sürümünü düzenliyorsunuz. Değişikliklerinizi yapıp taslak olarak kaydedin veya yayımlayın.',
    ],
    'user-management' => [
        'force-2fa-disable' => 'İki aşamalı doğrulamayı kapat',
        'force-2fa-disable-description' => 'Bu kullanıcının iki aşamalı doğrulamasını kapatmak için alanda gösterilen metni yazın',
        'force-2fa-disable-challenge' => ':user için iki aşamalı doğrulamayı kapat',
        'pending' => 'Beklemede',
        'activation-pending' => 'Etkinleştirme bekleniyor',
    ],
    'permissions' => [
        'groups' => [
            'title' => 'Gruplar',
            'published' => 'Etkin',
            'draft' => 'Kapalı',
        ],
        'roles' => [
            'title' => 'Roller',
            'published' => 'Etkin',
            'draft' => 'Kapalı',
        ],
    ],
];
