<?php

use A17\Twill\Facades\TwillRoutes;
use App\Providers\PanelServiceProvider;
use Illuminate\Support\Facades\Route;

// Editör ve yönetici
TwillRoutes::module('pages', ['except' => ['reorder', 'feature', 'bulkFeature', 'duplicate']]);
TwillRoutes::module('articles', ['except' => ['reorder', 'feature', 'bulkFeature', 'duplicate']]);

// Menü yerleri sabittir: ekleme, silme ve yayından kaldırma uçları açılmaz.
TwillRoutes::module('menus', ['only' => ['browser']], ['only' => ['index', 'edit', 'update']]);

// Yalnızca yönetici. Kapı her uca uygulanır; menüde gizlemek yeterli değildir.
Route::middleware('can:'.PanelServiceProvider::MANAGE_SITE)->group(function () {
    TwillRoutes::module('redirects', ['except' => ['reorder', 'feature', 'bulkFeature', 'duplicate', 'preview', 'restoreRevision']]);
    TwillRoutes::singleton('siteSetting', ['only' => ['tags']], ['only' => ['update']]);
});
