<?php

namespace App\Providers;

use A17\Twill\Facades\TwillConfig;
use A17\Twill\Facades\TwillNavigation;
use A17\Twill\Facades\TwillPermissions;
use A17\Twill\Http\Requests\Admin\MediaRequest;
use A17\Twill\Models\User;
use A17\Twill\View\Components\Navigation\NavigationLink;
use App\Enums\PanelAction;
use App\Enums\PanelArea;
use App\Enums\PanelRole;
use App\Http\Requests\Twill\MediaUploadRequest;
use App\Panel\LastAdministrator;
use App\Panel\PanelAccess;
use App\Panel\PanelLink;
use App\Settings\SectionRegistry;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

/** Twill panelinin rolleri, yetki kapısı ve menüsü. */
class PanelServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(MediaRequest::class, MediaUploadRequest::class);
    }

    public function boot(): void
    {
        TwillPermissions::setRoleEnum(PanelRole::class);
        TwillConfig::maxRevisions(30);
        User::observe(LastAdministrator::class);

        // @can('panel', [PanelArea::Appearance, PanelAction::Publish])
        Gate::define('panel', fn (User $user, PanelArea $area, PanelAction $action) => app(PanelAccess::class)->allows($user, $area, $action));

        // Dokuz bölüm Twill'in tek satırlık menüsüne sığmaz; yalnızca yerleşim düzeltilir.
        View::composer('twill::partials.head', fn (\Illuminate\View\View $view) => $view->getFactory()
            ->startPush('extra_css', '<style>'.file_get_contents(resource_path('panel/header.css')).'</style>'));

        // Geçersiz SITE_KEY'de menü kurulmaz; web isteği zaten 503 alır.
        foreach ($this->navigation() as $link) {
            TwillNavigation::addLink($link);
        }
    }

    /** @return list<NavigationLink> panel belgesindeki dokuz bölüm */
    private function navigation(): array
    {
        $links = [];

        foreach (PanelArea::cases() as $area) {
            $sections = $this->sections($area);
            $children = [...$this->before($area), ...array_column($sections, 1), ...$this->after($area)];
            $title = $area === PanelArea::Content ? 'İçerik ve menüler' : $area->label();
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
            PanelArea::Content => [$this->module('pages', 'Sayfalar'), $this->module('articles', 'Haberler ve duyurular')],
            PanelArea::Forms => [$this->module('forms', 'Formlar')],
            PanelArea::Administration => [$this->module('users', 'Kullanıcılar')],
            default => [],
        };
    }

    /** @return list<array{PanelArea, NavigationLink}> bölümün gerektirdiği yetki ve bağlantısı */
    private function sections(PanelArea $area): array
    {
        $links = [];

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
            PanelArea::Appearance => [PanelLink::to('Tasarım kütüphanesi', 'kutuphane.index', prefix: 'kutuphane.')],
            PanelArea::Privacy => [PanelLink::to('Tercih kayıtları', 'tercih-kayitlari.index')],
            PanelArea::Integrations => array_map(fn (PanelLink $link) => $link->onlyWhen(fn () => $this->sees(PanelArea::Administration)), [
                PanelLink::to('API anahtarları', 'api-anahtarlari.index'),
                PanelLink::to('Bildirim kayıtları', 'bildirimler.index'),
            ]),
            PanelArea::Seo => [$this->module('redirects', 'Yönlendirmeler')],
            PanelArea::Administration => [
                PanelLink::to('Geçmiş', 'gecmis.index'),
                PanelLink::to('Ayar paketi', 'paket.index', prefix: 'paket.'),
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
