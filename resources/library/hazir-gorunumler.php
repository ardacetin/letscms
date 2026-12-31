<?php

/*
 * Bütün kurulumlara gelen ön ayarlar. Değerler "Tema ayarları" bölümünün alanlarıdır;
 * yazılmayan alan sitenin kendi ayarında kalır. Markaya ait renk veya ad içermez.
 */
return [
    'ferah' => [
        'name' => 'Ferah stüdyo',
        'description' => 'Büyük başlıklar, geniş boşluklar ve yuvarlak köşeler. Az sayıda, iri görselli içerik için.',
        'content' => [
            'header' => 'header-transparent', 'hero_default' => 'hero-fullbleed', 'card_default' => 'card-overlay', 'footer' => 'footer-signature',
            'text_size' => 'buyuk', 'title_size' => 'gosterisli', 'title_weight' => 'orta', 'title_tracking' => 'siki',
            'spacing' => 'genis', 'width' => 'genis', 'media_radius' => 'yuvarlak', 'control_radius' => 'hap',
            'font_display' => 'funnel-display', 'font_body' => 'hanken-grotesk',
            'color-paper' => '#ffffff', 'color-ink' => '#1d1a2f', 'color-muted' => '#5a5670', 'color-line' => '#d3d0e0', 'color-tint' => '#f0eff7',
            'color-brand' => '#43308c', 'color-on-brand' => '#ffffff', 'color-accent' => '#b7e4c7', 'color-on-accent' => '#1d1a2f',
        ],
    ],
    'sik-yayin' => [
        'name' => 'Sık yayın',
        'description' => 'Yoğun ızgara, kalın manşet ve keskin köşeler. Her gün çok sayıda haber giren siteler için.',
        'content' => [
            'header' => 'header-newspaper', 'hero_default' => 'hero-headlines', 'card_default' => 'card-digest', 'footer' => 'footer-masthead',
            'text_size' => 'buyuk', 'title_size' => 'manset', 'title_weight' => 'cok-kalin', 'title_tracking' => 'siki',
            'spacing' => 'siki', 'width' => 'olagan', 'media_radius' => 'keskin', 'control_radius' => 'keskin',
            'font_display' => 'schibsted-grotesk', 'font_body' => 'schibsted-grotesk',
            'color-paper' => '#ffffff', 'color-ink' => '#1b1b1b', 'color-muted' => '#595959', 'color-line' => '#cfcfcf', 'color-tint' => '#f2f2f2',
            'color-brand' => '#9c1c2e', 'color-on-brand' => '#ffffff', 'color-accent' => '#1b1b1b', 'color-on-accent' => '#ffffff',
        ],
    ],
    'sakin-kurum' => [
        'name' => 'Sakin kurum',
        'description' => 'Ölçülü başlıklar, tırnaklı yazı tipi ve sade bir menü. Vakıf, oda ve danışmanlık siteleri için.',
        'content' => [
            'header' => 'header-utility', 'hero_default' => 'hero-split', 'card_default' => 'card-dateline', 'footer' => 'footer-sitemap',
            'text_size' => 'olagan', 'title_size' => 'sakin', 'title_weight' => 'kalin', 'title_tracking' => 'olagan',
            'spacing' => 'dengeli', 'width' => 'olagan', 'media_radius' => 'hafif', 'control_radius' => 'hafif',
            'font_display' => 'bitter', 'font_body' => 'instrument-sans',
            'color-paper' => '#ffffff', 'color-ink' => '#16252e', 'color-muted' => '#4c5f6a', 'color-line' => '#c9d4da', 'color-tint' => '#eaf1f4',
            'color-brand' => '#155a72', 'color-on-brand' => '#ffffff', 'color-accent' => '#f2cb7d', 'color-on-accent' => '#16252e',
        ],
    ],
];
