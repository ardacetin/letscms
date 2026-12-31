<?php

namespace App\Providers;

use A17\Twill\Facades\TwillConfig;
use A17\Twill\Facades\TwillPermissions;
use A17\Twill\Http\Requests\Admin\MediaRequest;
use A17\Twill\Models\User;
use A17\Twill\Services\Listings\Filters\BasicFilter;
use App\Enums\PanelAction;
use App\Enums\PanelArea;
use App\Enums\PanelRole;
use App\Http\Requests\Twill\MediaUploadRequest;
use App\Panel\LastAdministrator;
use App\Panel\PanelAccess;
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

        // Rol adları sınıf sabitidir ve yetki denetiminde kullanılır; yalnızca listede çevrilir.
        View::composer(['twill::users.create', 'twill::users.form'], fn (\Illuminate\View\View $view) => $view->with('roleList', collect($view->getData()['roleList'] ?? [])
            ->map(fn (array|string $role) => is_string($role) ? __($role) : ['label' => __($role['label'])] + $role)->all()));
        View::composer('twill::layouts.listing', fn (\Illuminate\View\View $view) => collect($view->getData()['hiddenFilters'] ?? [])
            ->filter(fn (BasicFilter $filter) => $filter->getQueryString() === 'role')
            ->each(fn (BasicFilter $filter) => $filter->options(collect(array_map(__(...), PanelRole::toArray())))));
    }
}
