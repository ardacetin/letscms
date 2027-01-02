<?php

use A17\Twill\Facades\TwillRoutes;
use App\Http\Controllers\Twill\ApiKeyController;
use App\Http\Controllers\Twill\AssistantController;
use App\Http\Controllers\Twill\BackupController;
use App\Http\Controllers\Twill\ConnectionTestController;
use App\Http\Controllers\Twill\ConsentRecordController;
use App\Http\Controllers\Twill\FormEntryController;
use App\Http\Controllers\Twill\HistoryController;
use App\Http\Controllers\Twill\LibraryController;
use App\Http\Controllers\Twill\MissingPageController;
use App\Http\Controllers\Twill\OverviewController;
use App\Http\Controllers\Twill\PackageController;
use App\Http\Controllers\Twill\PreviewController;
use App\Http\Controllers\Twill\ResetController;
use App\Http\Controllers\Twill\SettingsController;
use App\Http\Controllers\Twill\TwoFactorController;
use App\Http\Controllers\Twill\WebhookController;
use App\Http\Controllers\Twill\WordPressController;
use Illuminate\Support\Facades\Route;

/*
 * Bölüm yetkileri App\Http\Middleware\AuthorizePanel içinde, rota adına göre
 * denetlenir. Buraya eklenen yeni uç, orada adı geçmiyorsa yalnızca yöneticiye açılır.
 */

Route::get('/', OverviewController::class)->name('dashboard');

$except = ['reorder', 'feature', 'bulkFeature'];
TwillRoutes::module('pages', ['except' => $except]);
TwillRoutes::module('articles', ['except' => $except]);
TwillRoutes::module('forms', ['except' => $except]);
TwillRoutes::module('redirects', ['except' => [...$except, 'duplicate']]);
TwillRoutes::module('types', ['except' => [...$except, 'duplicate']]);
TwillRoutes::module('entries', ['except' => ['feature', 'bulkFeature']]);
TwillRoutes::module('terms', ['except' => ['feature', 'bulkFeature', 'duplicate', 'preview', 'restoreRevision']]);

Route::controller(SettingsController::class)->prefix('ayarlar/{section}')->name('ayar.')->group(function () {
    Route::get('/', 'edit')->name('edit');
    Route::put('/', 'update')->name('update');
    Route::get('yayin', 'review')->name('yayin');
    Route::post('yayin', 'publish')->name('yayimla');
    Route::post('taslak-sil', 'discard')->name('taslak-sil');
    Route::post('varsayilan', 'defaults')->name('varsayilan');
    Route::post('duzelt/{index}', 'fix')->whereNumber('index')->name('duzelt');
    Route::get('surum/{number}', 'version')->whereNumber('number')->name('surum');
    Route::post('surum/{number}', 'restore')->whereNumber('number')->name('geri-al');
    Route::post('gizli/{field}/sil', 'forgetSecret')->name('gizli-sil');
});

Route::get('onizle', [PreviewController::class, 'frame'])->name('onizleme.cerceve');
Route::get('onizleme/{path?}', [PreviewController::class, 'page'])->where('path', '.*')->name('onizleme.sayfa');

Route::controller(LibraryController::class)->prefix('tasarim-kutuphanesi')->name('kutuphane.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('sayfa', 'builder')->name('builder');
    Route::get('onizleme', 'preview')->name('preview');
    Route::get('gorsel/{file}.webp', 'image')->where('file', '[a-z0-9-]+')->name('image');
    Route::post('ayar-grubu', 'storePreset')->name('preset.store');
    Route::delete('ayar-grubu/{preset}', 'destroyPreset')->whereNumber('preset')->name('preset.destroy');
    Route::post('uygula', 'apply')->name('apply');
    Route::get('{id}', 'show')->where('id', '[a-z0-9-]+')->name('show');
});

Route::controller(ConsentRecordController::class)->prefix('tercih-kayitlari')->name('tercih-kayitlari.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::delete('suresi-dolan', 'purge')->name('purge');
});

Route::controller(FormEntryController::class)->prefix('form-yanitlari')->name('yanitlar.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('csv', 'export')->name('export');
    Route::get('{entry}', 'show')->whereNumber('entry')->name('show');
    Route::get('{entry}/dosya/{index}', 'file')->whereNumber(['entry', 'index'])->name('file');
    Route::delete('/', 'destroy')->name('destroy');
});

Route::controller(ApiKeyController::class)->prefix('api-anahtarlari')->name('api-anahtarlari.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::delete('{key}', 'revoke')->whereNumber('key')->name('revoke');
});

Route::controller(WebhookController::class)->prefix('bildirimler')->name('bildirimler.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('deneme/{slot}', 'test')->whereNumber('slot')->name('test');
    Route::post('{delivery}/yeniden', 'retry')->whereNumber('delivery')->name('retry');
});

Route::post('baglanti-sina/{service}', ConnectionTestController::class)->name('baglanti-sina.test');
Route::post('eposta-dene', [ConnectionTestController::class, 'mail'])->name('eposta-dene.test');

Route::post('yapay-zeka', AssistantController::class)->middleware('throttle:yapay-zeka')->name('yapay-zeka.run');
Route::post('yapay-zeka-dene', [ConnectionTestController::class, 'assistant'])->name('yapay-zeka-dene.test');

Route::controller(TwoFactorController::class)->group(function () {
    Route::get('giris-dogrula', 'form')->name('giris-dogrula.form');
    Route::post('giris-dogrula', 'check')->name('giris-dogrula.check');
    Route::get('iki-asamali-giris', 'index')->name('iki-asama.index');
    Route::post('iki-asamali-giris', 'enable')->name('iki-asama.enable');
    Route::post('iki-asamali-giris/yedek-kodlar', 'renew')->name('iki-asama.renew');
    Route::post('iki-asamali-giris/kapat', 'disable')->name('iki-asama.disable');
    Route::delete('iki-asamali-giris/{user}', 'reset')->whereNumber('user')->name('iki-asama.reset');
});

Route::controller(MissingPageController::class)->prefix('bulunamayan-sayfalar')->name('bulunamayanlar.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('{missing}/yonlendir', 'redirect')->whereNumber('missing')->name('redirect');
    Route::delete('{missing}', 'destroy')->whereNumber('missing')->name('destroy');
    Route::delete('/', 'clear')->name('clear');
});

Route::get('gecmis', HistoryController::class)->name('gecmis.index');

Route::controller(ResetController::class)->prefix('siteyi-sifirla')->name('sifirla.')->group(function () {
    Route::get('/', 'show')->name('show');
    Route::post('onay', 'agree')->name('agree');
    Route::post('vazgec', 'cancel')->name('cancel');
    Route::delete('/', 'run')->name('run');
});

Route::controller(BackupController::class)->prefix('yedekler')->name('yedekler.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::post('yukle', 'upload')->name('upload');
    Route::get('{name}/indir', 'download')->name('download');
    Route::get('{name}/geri-yukle', 'confirm')->name('confirm');
    Route::post('{name}/geri-yukle', 'restore')->name('restore');
    Route::delete('{name}', 'destroy')->name('destroy');
});

Route::controller(WordPressController::class)->prefix('wordpress-aktarimi')->name('wordpress.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('dosya', 'upload')->name('upload');
    Route::delete('dosya/{file}', 'forget')->name('forget');
    Route::post('oku', 'read')->name('read');
    Route::post('basla', 'start')->name('start');
    Route::post('yenile', 'refresh')->name('refresh');
    Route::post('adim', 'step')->name('step');
    Route::delete('/', 'stop')->name('stop');
});

Route::controller(PackageController::class)->prefix('ayar-paketi')->name('paket.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('indir', 'export')->name('export');
    Route::post('incele', 'inspect')->name('inspect');
    Route::post('uygula', 'import')->name('import');
});
