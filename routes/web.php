<?php

use App\Http\Controllers\Front\ConsentController;
use App\Http\Controllers\Front\ContentController;
use App\Http\Controllers\Front\FormController;
use App\Http\Controllers\Front\NewsletterController;
use App\Http\Controllers\Front\SitemapController;
use App\Http\Middleware\ShowMaintenance;
use Illuminate\Support\Facades\Route;

// Oturum açmaz ve çerez bırakmaz; aynı kaynaktan geldiği denetleyicide doğrulanır.
Route::post('tercih', ConsentController::class)
    ->withoutMiddleware('web')
    ->middleware('throttle:tercih')
    ->name('consent.store');

Route::get('robots.txt', [SitemapController::class, 'robots'])->name('robots');

Route::middleware(ShowMaintenance::class)->group(function () {
    Route::get('sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');

    Route::post('form/{form}', FormController::class)
        ->whereNumber('form')
        ->middleware('throttle:form')
        ->name('form.send');

    Route::post('bulten', NewsletterController::class)->middleware('throttle:form')->name('newsletter.send');

    // Sayfalar, haberler, eski adresler ve yönlendirmeler. En sonda kalmalıdır.
    Route::get('{path?}', ContentController::class)
        ->where('path', '.*')
        ->name('content');
});
