<?php

namespace App\Providers;

use A17\Twill\Facades\TwillConfig;
use A17\Twill\Facades\TwillPermissions;
use A17\Twill\Http\Controllers\Admin\MediaLibraryController as TwillMediaLibraryController;
use A17\Twill\Http\Controllers\Admin\UserController as TwillUserController;
use A17\Twill\Http\Requests\Admin\FileRequest;
use A17\Twill\Http\Requests\Admin\MediaRequest;
use A17\Twill\Models\User;
use A17\Twill\Services\Listings\Filters\BasicFilter;
use App\Assistant\Assistant;
use App\Enums\PanelAction;
use App\Enums\PanelArea;
use App\Enums\PanelRole;
use App\Forms\Upload;
use App\Http\Controllers\Twill\MediaLibraryController;
use App\Http\Controllers\Twill\UserController;
use App\Http\Requests\Twill\DocumentUploadRequest;
use App\Http\Requests\Twill\MediaUploadRequest;
use App\Panel\Look;
use App\Panel\NoticeChannel;
use App\Panel\PanelAccess;
use App\Panel\ProtectAccounts;
use Illuminate\Foundation\Vite;
use Illuminate\Notifications\Channels\MailChannel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

/** Twill panelinin rolleri, yetki kapısı ve menüsü. */
class PanelServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(TwillMediaLibraryController::class, MediaLibraryController::class);
        $this->app->bind(TwillUserController::class, UserController::class);
        $this->app->bind(MediaRequest::class, MediaUploadRequest::class);
        $this->app->bind(FileRequest::class, DocumentUploadRequest::class);
        $this->app->bind(MailChannel::class, NoticeChannel::class);
    }

    public function boot(): void
    {
        TwillPermissions::setRoleEnum(PanelRole::class);
        TwillConfig::maxRevisions(30);

        // Hosting daha küçük dosyaya izin veriyorsa yükleyici bunu baştan söyler; yoksa yükleme nedensiz başarısız olur.
        foreach (['media_library', 'file_library'] as $library) {
            config(["twill.$library.filesize_limit" => min((int) config("twill.$library.filesize_limit"), Upload::server())]);
        }
        User::observe(ProtectAccounts::class);

        // @can('panel', [PanelArea::Appearance, PanelAction::Publish])
        Gate::define('panel', fn (User $user, PanelArea $area, PanelAction $action) => app(PanelAccess::class)->allows($user, $area, $action));

        // Panelin görünümü Twill'in stilinden sonra yüklenir; renk, sitenin yayındaki marka rengidir.
        View::composer('twill::partials.head', fn (\Illuminate\View\View $view) => $view->getFactory()->startPush('extra_css',
            app(Vite::class)('resources/panel/twill.css').'<style>'.app(Look::class)->css().'</style><meta name="panel-not-saved" content="'.e(__('Kaydedilemedi.')).'">'
            .'<meta name="panel-words" content="'.e(json_encode(['tabs' => __('Form bölümleri'), 'error' => __('hata var'), 'icons' => ['expand' => __('Satırı aç veya kapat'), 'add' => __('Altına satır ekle'), 'more-dots' => __('Satır işlemleri')]])).'">'
            .'<meta name="panel-blocked" content="'.e(__('Sunucunun güvenlik duvarı bu isteği engelledi; değişiklik kaydedilmedi. Hosting sağlayıcınızdan ModSecurity\'yi /admin adresi için kapatmasını isteyin.')).'">'));

        View::composer('twill::layouts.main', function (\Illuminate\View\View $view) {
            $view->getFactory()->startPush('extra_js', app(Vite::class)('resources/panel/twill.js'));
            // Yapay zekâ yardımcısı kapalıyken veya kullanıcıya kapalıyken hiçbir dosyası yüklenmez.
            $user = Auth::guard('twill_users')->user();

            if ($user !== null && app(Assistant::class)->enabled() && app(Assistant::class)->allows($user)) {
                $view->getFactory()->startPush('extra_js', view('panel.assistant')->render());
            }
        });

        // Rol adları sınıf sabitidir ve yetki denetiminde kullanılır; yalnızca listede çevrilir.
        // Kullanıcı listesindeki rol süzgeci aynı adlı değişkeni kendi biçimiyle ezdiği için liste burada kurulur.
        View::composer(['twill::users.create', 'twill::users.form'], fn (\Illuminate\View\View $view) => $view->with('roleList', collect(PanelRole::toArray())
            ->map(fn (string $label, string $role) => ['value' => $role, 'label' => __($label)])->values()->all()));
        View::composer('twill::layouts.listing', fn (\Illuminate\View\View $view) => collect($view->getData()['hiddenFilters'] ?? [])
            ->filter(fn (BasicFilter $filter) => $filter->getQueryString() === 'role')
            ->each(fn (BasicFilter $filter) => $filter->options(collect(array_map(__(...), PanelRole::toArray())))));
    }
}
