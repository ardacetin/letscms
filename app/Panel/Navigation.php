<?php

namespace App\Panel;

use A17\Twill\Facades\TwillNavigation;
use A17\Twill\View\Components\Navigation\NavigationLink;
use App\Entries\Types;
use App\Enums\PanelAction;
use App\Enums\PanelArea;
use App\Models\Type;
use App\Settings\SectionRegistry;
use Illuminate\Support\Facades\Auth;

/** Panel menüsü. Adlar kullanıcının dilinde kurulduğu için oturum açıldıktan sonra kurulur (OpenPanel). */
class Navigation
{
    public function build(): void
    {
        TwillNavigation::swap(new \A17\Twill\TwillNavigation);

        foreach ($this->navigation() as $link) {
            TwillNavigation::addLink($link);
        }
    }

    /** @return list<NavigationLink> panel belgesindeki bölümler; ayrı yetkisi olan alt bağlantılar başka başlığın altında durabilir */
    private function navigation(): array
    {
        $links = [];

        foreach (PanelArea::cases() as $area) {
            $sections = $this->sections($area);
            $children = [...$this->before($area), ...array_column($sections, 1), ...$this->after($area)];
            $title = $area === PanelArea::Content ? __('İçerik ve menüler') : $area->label();
            // Alt bölümlerin yetkisi ayrı olabilir; başlık, kullanıcının açabildiği ilk sayfaya gider.
            $entries = [[$area, $children[0] ?? null], ...$sections];
            $earlier = [];

            foreach (array_filter($entries, fn (array $entry) => $entry[1] !== null) as [$needed, $target]) {
                if (in_array($needed, $earlier, true)) {
                    continue;
                }

                $link = clone $target;
                $before = $earlier;
                $links[] = $link->title($title)
                    ->onlyWhen(fn () => $this->sees($needed) && ! collect($before)->contains(fn (PanelArea $other) => $this->sees($other)))
                    ->setChildren(count($children) > 1 ? $children : [])->doNotAddSelfAsFirstChild();
                $earlier[] = $needed;
            }
        }

        return $links;
    }

    /** @return list<NavigationLink> */
    private function before(PanelArea $area): array
    {
        return match ($area) {
            PanelArea::Content => [$this->module('pages', __('Sayfalar')), $this->module('articles', __('Haberler ve duyurular')), ...$this->contentTypes()],
            PanelArea::Forms => [$this->module('forms', __('Formlar'))],
            PanelArea::Administration => [$this->module('users', __('Kullanıcılar'))],
            default => [],
        };
    }

    /** @return list<NavigationLink> panelden tanımlanan her içerik türü kendi bağlantısını alır */
    private function contentTypes(): array
    {
        return app(Types::class)->all()->map(fn (Type $type) => PanelLink::to((string) $type->title, 'entries.index', ['tur' => $type->id])
            ->activeWhen(fn () => request()->routeIs('twill.entries.*', 'twill.terms.*') && request()->attributes->get('icerik-turu') === $type->id))->values()->all();
    }

    /** @return list<array{PanelArea, NavigationLink}> bölümün gerektirdiği yetki ve bağlantısı */
    private function sections(PanelArea $area): array
    {
        $links = $area === PanelArea::Forms
            ? [[PanelArea::Entries, PanelLink::to(__('Form yanıtları'), 'yanitlar.index', prefix: 'yanitlar.')->onlyWhen(fn () => $this->sees(PanelArea::Entries))]] : [];

        foreach (app(SectionRegistry::class)->all() as $key => $section) {
            if ($section->menuArea() === $area) {
                $links[] = [$section->area(), PanelLink::to($section->title(), 'ayar.edit', ['section' => $key], 'ayar.')->onlyWhen(fn () => $this->sees($section->area()))];
            }
        }

        return $links;
    }

    /** @return list<NavigationLink> */
    private function after(PanelArea $area): array
    {
        return match ($area) {
            PanelArea::Content => [$this->module('types', __('İçerik türleri'))->onlyWhen(fn () => $this->sees(PanelArea::General))],
            PanelArea::Appearance => [PanelLink::to(__('Tasarım kütüphanesi'), 'kutuphane.index', prefix: 'kutuphane.')],
            PanelArea::Tools => [PanelLink::to(__('Tercih kayıtları'), 'tercih-kayitlari.index')->onlyWhen(fn () => $this->sees(PanelArea::Privacy))],
            PanelArea::Integrations => array_map(fn (PanelLink $link) => $link->onlyWhen(fn () => $this->sees(PanelArea::Administration)), [
                PanelLink::to(__('API anahtarları'), 'api-anahtarlari.index'),
                PanelLink::to(__('Bildirim kayıtları'), 'bildirimler.index'),
            ]),
            PanelArea::Seo => [
                $this->module('redirects', __('Yönlendirmeler')),
                PanelLink::to(__('Bulunamayan sayfalar'), 'bulunamayanlar.index', prefix: 'bulunamayanlar.'),
            ],
            PanelArea::Administration => [
                PanelLink::to(__('İki aşamalı giriş'), 'iki-asama.index'),
                PanelLink::to(__('Geçmiş'), 'gecmis.index'),
                PanelLink::to(__('Yedekler'), 'yedekler.index', prefix: 'yedekler.'),
                PanelLink::to(__('WordPress\'ten aktar'), 'wordpress.index', prefix: 'wordpress.'),
                PanelLink::to(__('Ayar paketi'), 'paket.index', prefix: 'paket.'),
                PanelLink::to(__('Siteyi sıfırla'), 'sifirla.show'),
            ],
            default => [],
        };
    }

    private function module(string $module, string $title): NavigationLink
    {
        return NavigationLink::make()->forModule($module)->title($title);
    }

    private function sees(PanelArea $area): bool
    {
        return Auth::guard('twill_users')->user()?->can('panel', [$area, PanelAction::View]) ?? false;
    }
}
