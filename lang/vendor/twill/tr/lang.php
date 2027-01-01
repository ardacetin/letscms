<?php

/*
 * Twill'in Türkçe panel çevirisinde eksik, bozuk veya yanıltıcı metinler. Paketin kendi
 * çevirisiyle birleşir; burada olmayan anahtarlar vendor'dan gelir.
 */
return [
    'auth' => [
        'auth-causer' => 'Oturum işlemleri',
        'back-to-login' => 'Girişe dön',
        'forgot-password' => 'Parolamı unuttum',
    ],
    'dashboard' => [
        'search-placeholder' => 'Her yerde ara…',
        'activities' => [
            'login' => 'Oturum açıldı',
            'logout' => 'Oturum kapatıldı',
            'duplicated' => 'Kopyalandı',
        ],
    ],
    'fields' => [
        // Twill düğmeyi "etiket + alan adı" olarak birleştirir: "Bir belge seçin".
        'files' => ['add-label' => 'Bir'],
        'browser' => [
            'add-label' => 'Seç:',
        ],
        'map' => [
            'hide' => 'Haritayı&nbsp;gizle',
            'show' => 'Haritayı&nbsp;göster',
        ],
        'block-editor' => [
            'select-existing' => 'Var olanı seç',
        ],
    ],
    'form' => [
        'options' => 'Seçenekler',
        'dialogs' => [
            'delete' => [
                'confirm' => 'Sil',
                'confirmation' => 'Emin misiniz?<br />Bu işlem geri alınamaz.',
            ],
        ],
    ],
    'lang-manager' => [
        'published' => 'Yayında',
    ],
    'listing' => [
        'dialogs' => [
            'delete' => [
                'disclaimer' => 'Öğe tamamen silinmez, çöp kutusuna taşınır.',
                'move-to-trash' => 'Çöp kutusuna taşı',
            ],
        ],
        'publish' => [
            'published' => ':modelTitle yayınlandı.',
        ],
        'bulk-publish' => [
            'error' => 'Bir sorun oluştu. Seçilen kayıtlar yayınlanamadı.',
        ],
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
        'admin' => 'Yönetici',
        'cms-users' => 'Kullanıcılar',
        'media-library' => 'Medya',
        'open-live-site' => 'Siteyi aç',
        'profile' => 'Profil',
    ],
    'publisher' => [
        'save' => 'Taslak olarak kaydet',
        'save-close' => 'Taslak olarak kaydet ve kapat',
        'save-new' => 'Taslak olarak kaydet ve yeni oluştur',
        'publish-close' => 'Yayınla ve kapat',
        'publish-new' => 'Yayınla ve yeni oluştur',
        'update-close' => 'Yayınla ve kapat',
        'update-new' => 'Yayınla ve yeni oluştur',
        'published-on' => 'Yayın tarihi',
        'immediate' => 'Hemen',
        'restore-message' => 'Bu içeriğin eski bir sürümünü düzenliyorsunuz (:user, :date). Gerekiyorsa değiştirip yeni sürüm olarak kaydetmek için geri yükleyin.',
        'save-success' => 'İçerik kaydedildi.',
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
        '2fa-description' => 'Bu QR kodunu Google Authenticator uyumlu bir uygulamayla okutun ve kaydetmeden önce tek seferlik kodu aşağıya yazın. Uyumlu uygulamaların listesi <a href=":link" target="_blank" rel="noopener">burada</a>.',
        'edit-modal-title' => 'Kullanıcı adını düzenle',
        'force-2fa-disable' => 'İki aşamalı doğrulamayı kapat',
        'force-2fa-disable-description' => 'Bu kullanıcının iki aşamalı doğrulamasını kapatmak için alanda gösterilen metni yazın',
        'force-2fa-disable-challenge' => ':user için iki aşamalı doğrulamayı kapat',
        'pending' => 'Beklemede',
        'activation-pending' => 'Etkinleştirme bekleniyor',
    ],
    'emails' => [
        'problems' => '":actionText" düğmesi çalışmıyorsa bu adresi tarayıcınıza yapıştırın: [:url](:url)',
    ],
    'media-library' => [
        'filter-select-label' => 'Etikete göre filtrele',
        'dialogs' => [
            'delete' => [
                'delete-media-desc' => 'Emin misiniz?<br />Bu işlem geri alınamaz.',
            ],
            'replace' => [
                'replace-media-desc' => 'Emin misiniz?<br />Bu işlem geri alınamaz.',
            ],
        ],
    ],
    'notifications' => [
        'reset' => [
            'content' => 'Bu e-postayı parola sıfırlama isteği aldığımız için gönderdik. İsteği siz yapmadıysanız bir şey yapmanız gerekmez.',
        ],
        'welcome' => [
            'content' => ':name sitesinde sizin için bir hesap açıldı.',
        ],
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
    'wysiwyg' => [
        'link_window' => [
            'internal_browser_link' => 'Site içi içerik seç',
            'link' => 'Bağlantı',
            'link_placeholder' => 'https://…',
            'open_in_new_window' => 'Yeni sekmede aç',
            // 'save' bilerek yok: Twill aynı anahtarı Vazgeç düğmesinde de kullanıyor.
            'text' => 'Görünen metin',
            'title' => 'Bağlantıyı düzenle',
        ],
    ],
];
