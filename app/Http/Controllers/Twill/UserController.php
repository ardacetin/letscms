<?php

namespace App\Http\Controllers\Twill;

use A17\Twill\Http\Controllers\Admin\UserController as TwillUserController;
use A17\Twill\Services\Listings\Columns\Text;
use A17\Twill\Services\Listings\TableColumns;
use App\Enums\PanelRole;

/** Twill bu listenin başlıklarını ve rol adlarını yalnızca İngilizce yazar. */
class UserController extends TwillUserController
{
    public function getIndexTableColumns(): TableColumns
    {
        return TableColumns::make([
            Text::make()->field('name')->title(__('Ad'))->linkToEdit()->sortable(),
            Text::make()->field('email')->title(__('E-posta'))->sortable(),
            Text::make()->field('role')->title(__('Rol'))->sortable()
                ->customRender(fn ($user) => e(__(PanelRole::toArray()[$user->role] ?? $user->role))),
            Text::make()->field('last_login_at')->title(__('Son giriş'))->sortable()
                ->customRender(fn ($user) => $user->last_login_at?->diffForHumans() ?? '-'),
        ]);
    }
}
