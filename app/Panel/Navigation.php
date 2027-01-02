<?php

namespace App\Panel;

use A17\Twill\Facades\TwillNavigation;
use A17\Twill\View\Components\Navigation\NavigationLink;
use App\Entries\Types;
use App\Enums\PanelAction;
use App\Enums\PanelArea;
use App\Models\Type;
use App\Settings\SectionRegistry;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Support\Facades\Auth;

/**
 * Panel menüsü: her gün kullanılan içerik üstte, sitenin görünümü ortada, seyrek açılan sistem ekranları altta.
 * Adlar ve yetkiler kullanıcıya göre değiştiği için oturum açıldıktan sonra kurulur (OpenPanel).
 */
#[Singleton]
class Navigation
{
    /** @var array<string, list<NavigationLink>> başlık => bağlantılar */
    public private(set) array $groups = [];

    /** @var list<string> menüde yeri belirlenmiş ayar bölümleri */
    private array $placed = [];

    public function build(): void
    {
        TwillNavigation::swap(new \A17\Twill\TwillNavigation);
        $this->placed = [];
        $this->groups = array_filter(array_map(fn (array $links) => array_values(array_filter($links)), $this->tree()));

        foreach ($this->groups as $links) {
            foreach ($links as $link) {
                TwillNavigation::addLink($link);
            }
        }
    }

    /** @return array<string, list<NavigationLink|null>> */
    private function tree(): array
    {
        $administers = PanelArea::Administration;

        $tree = [
            '' => [
                PanelLink::to(__('Özet'), 'dashboard'),
                NavigationLink::make()->title(__('Siteyi aç'))->toExternalUrl(url('/'))->shouldOpenInNewWindow(),
            ],
            __('İçerik') => [
                $this->module('pages', __('Sayfalar')),
                $this->module('articles', __('Haberler ve duyurular')),
                ...$this->contentTypes(),
                $this->media(),
                $this->folder(__('Formlar'), [
                    $this->module('forms', __('Formlar'), PanelArea::Forms),
                    $this->screen(__('Form yanıtları'), 'yanitlar', PanelArea::Entries, true),
                    $this->section('form-yanitlari'),
                ]),
            ],
            __('Site') => [
                $this->section('menuler'),
                $this->folder(__('Görünüm'), [$this->section('gorunum'), $this->screen(__('Tasarım kütüphanesi'), 'kutuphane', PanelArea::Appearance, true)]),
                $this->folder(__('Site araçları'), [
                    ...array_map($this->section(...), array_keys(app(SectionRegistry::class)->area(PanelArea::Tools))),
                    $this->section('gizlilik'),
                    $this->screen(__('Tercih kayıtları'), 'tercih-kayitlari', PanelArea::Privacy),
                ]),
                $this->folder(__('SEO ve yönlendirmeler'), [
                    $this->section('seo'),
                    $this->module('redirects', __('Yönlendirmeler'), PanelArea::Seo),
                    $this->screen(__('Bulunamayan sayfalar'), 'bulunamayanlar', PanelArea::Seo, true),
                ]),
                $this->folder(__('Genel ayarlar'), [
                    $this->section('genel'),
                    $this->section('icerik'),
                    $this->module('types', __('İçerik türleri'), PanelArea::General),
                ]),
            ],
            __('Sistem') => [
                $this->folder(__('Entegrasyonlar'), [
                    $this->section('entegrasyonlar'),
                    $this->section('eposta'),
                    $this->section('yapay-zeka'),
                    $this->section('api'),
                    $this->screen(__('API anahtarları'), 'api-anahtarlari', $administers),
                    $this->section('webhook'),
                    $this->screen(__('Bildirim kayıtları'), 'bildirimler', $administers),
                ]),
                $this->folder(__('Kullanıcılar'), [
                    $this->module('users', __('Kullanıcılar'), $administers),
                    $this->section('yetkiler'),
                    $this->section('giris-guvenligi'),
                    $this->screen(__('İki aşamalı giriş'), 'iki-asama', $administers),
                    $this->screen(__('Geçmiş'), 'gecmis', $administers),
                ]),
                $this->folder(__('Bakım'), [
                    $this->screen(__('Yedekler'), 'yedekler', $administers, true),
                    $this->section('yedekleme'),
                    $this->screen(__('WordPress\'ten aktar'), 'wordpress', $administers, true),
                    $this->screen(__('Ayar paketi'), 'paket', $administers, true),
                    $this->sees($administers) ? PanelLink::to(__('Siteyi sıfırla'), 'sifirla.show') : null,
                ]),
            ],
        ];

        // Menüye yazılması unutulan yeni bölüm de bulunabilsin.
        return $tree + [__('Diğer') => array_map($this->section(...), array_diff(array_keys(app(SectionRegistry::class)->all()), $this->placed))];
    }

    /** Aynı işin ekranları tek başlıkta; başlık, kullanıcının açabildiği ilk ekrana gider. */
    private function folder(string $title, array $children): ?NavigationLink
    {
        $children = array_values(array_filter($children));

        return count($children) < 2 ? $children[0] ?? null
            : (clone $children[0])->title($title)->setChildren($children)->doNotAddSelfAsFirstChild();
    }

    /** @return list<NavigationLink> panelden tanımlanan her içerik türü kendi bağlantısını alır */
    private function contentTypes(): array
    {
        return ! $this->sees(PanelArea::Content) ? [] : app(Types::class)->all()->map(fn (Type $type) => PanelLink::to((string) $type->title, 'entries.index', ['tur' => $type->id])
            ->activeWhen(fn () => request()->routeIs('twill.entries.*', 'twill.terms.*') && request()->attributes->get('icerik-turu') === $type->id))->values()->all();
    }

    /** Medya kütüphanesi bulunulan ekranın üstünde pencere olarak açılır. */
    private function media(): ?NavigationLink
    {
        return Auth::guard('twill_users')->user()?->can('access-media-library')
            ? NavigationLink::make()->title(__('Medya'))->withAttributes(['data-medialib-btn', 'data-closenav-btn']) : null;
    }

    private function section(string $key): ?NavigationLink
    {
        $this->placed[] = $key;
        $section = app(SectionRegistry::class)->find($key);

        return $this->sees($section->area()) ? PanelLink::to($section->title(), 'ayar.edit', ['section' => $key], 'ayar.') : null;
    }

    /** @param bool $nested alt adresleri de bu bağlantıyı seçili tutar */
    private function screen(string $title, string $route, PanelArea $area, bool $nested = false): ?NavigationLink
    {
        return $this->sees($area) ? PanelLink::to($title, "$route.index", prefix: $nested ? "$route." : null) : null;
    }

    private function module(string $module, string $title, PanelArea $area = PanelArea::Content): ?NavigationLink
    {
        return $this->sees($area) ? NavigationLink::make()->forModule($module)->title($title) : null;
    }

    private function sees(PanelArea $area): bool
    {
        return Auth::guard('twill_users')->user()?->can('panel', [$area, PanelAction::View]) ?? false;
    }
}
