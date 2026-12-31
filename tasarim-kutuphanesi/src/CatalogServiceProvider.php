<?php

namespace Katalog;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Yerel tasarım kataloğu. Yalnızca APP_ENV=local iken AppServiceProvider tarafından
 * kaydedilir; bu dizin müşteri paketine girmez.
 */
class CatalogServiceProvider extends ServiceProvider
{
    public const PATH = 'tasarim-kutuphanesi';

    public function boot(): void
    {
        $this->loadViewsFrom(dirname(__DIR__).'/views', 'katalog');

        Route::middleware('web')->prefix(self::PATH)->name('katalog.')->controller(CatalogController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('sayfa', 'builder')->name('builder');
            Route::get('onizleme', 'preview')->name('preview');
            Route::get('ayar', 'settings')->name('settings');
            Route::get('gorsel/{file}', 'image')->where('file', '[a-z0-9-]+\.jpg')->name('image');
            Route::get('{id}', 'show')->where('id', '[a-z0-9-]+')->name('show');
        });
    }
}
