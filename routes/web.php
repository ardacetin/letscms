<?php

use App\Http\Controllers\Front\ContactController;
use App\Http\Controllers\Front\ContentController;
use App\Http\Controllers\Front\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('robots.txt', [SitemapController::class, 'robots'])->name('robots');

Route::post('form/iletisim', ContactController::class)
    ->middleware('throttle:contact')
    ->name('contact.send');

// Sayfalar, haberler, eski adresler ve yönlendirmeler. En sonda kalmalıdır.
Route::get('{path?}', ContentController::class)
    ->where('path', '.*')
    ->name('content');
