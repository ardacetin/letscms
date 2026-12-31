<?php

namespace App\Providers;

use A17\Twill\Facades\TwillConfig;
use A17\Twill\Facades\TwillNavigation;
use A17\Twill\Facades\TwillPermissions;
use A17\Twill\Http\Requests\Admin\MediaRequest;
use A17\Twill\Models\User;
use A17\Twill\View\Components\Navigation\NavigationLink;
use App\Enums\PanelRole;
use App\Http\Requests\Twill\MediaUploadRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/** Twill panelinin rolleri, yetki kapıları ve menüsü. */
class PanelServiceProvider extends ServiceProvider
{
    /** Site ayarları, yönlendirmeler ve diğer sistem işleri. */
    public const MANAGE_SITE = 'manage-site';

    public function register(): void
    {
        $this->app->bind(MediaRequest::class, MediaUploadRequest::class);
    }

    public function boot(): void
    {
        TwillPermissions::setRoleEnum(PanelRole::class);
        TwillConfig::maxRevisions(30);

        Gate::define(self::MANAGE_SITE, fn (User $user) => $user->isPublished()
            && ($user->isSuperAdmin() || $user->role === 'ADMIN'));

        $canManage = fn () => Auth::guard('twill_users')->user()?->can(self::MANAGE_SITE) ?? false;

        TwillNavigation::addLink(NavigationLink::make()->forModule('pages')->title('Sayfalar'));
        TwillNavigation::addLink(NavigationLink::make()->forModule('articles')->title('Haberler ve duyurular'));
        TwillNavigation::addLink(NavigationLink::make()->forModule('menus')->title('Menüler'));
        TwillNavigation::addLink(NavigationLink::make()->forModule('redirects')->title('Yönlendirmeler')->onlyWhen($canManage));
        TwillNavigation::addLink(NavigationLink::make()->forSingleton('siteSetting')->title('Site ayarları')->onlyWhen($canManage));
    }
}
