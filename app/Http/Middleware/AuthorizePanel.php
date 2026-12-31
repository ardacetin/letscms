<?php

namespace App\Http\Middleware;

use A17\Twill\Facades\TwillRoutes;
use A17\Twill\Models\User;
use App\Enums\PanelAction;
use App\Enums\PanelArea;
use App\Models\Article;
use App\Models\Form;
use App\Models\Page;
use App\Models\Redirect;
use App\Panel\PanelAccess;
use App\Settings\SectionRegistry;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Panelin bütün uçlarında bölüm yetkisini denetler. Menüde gizlemek yeterli
 * değildir; adresi bilen yetkisiz kullanıcı da burada durur. Listede olmayan uç
 * yalnızca yöneticiye açıktır.
 */
class AuthorizePanel
{
    private const MODULES = [
        'pages' => [PanelArea::Content, Page::class],
        'articles' => [PanelArea::Content, Article::class],
        'forms' => [PanelArea::Forms, Form::class],
        'redirects' => [PanelArea::Seo, Redirect::class],
    ];

    public function __construct(private readonly PanelAccess $access, private readonly SectionRegistry $sections) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('twill_users')->user();

        // Oturumu olmayanı Twill giriş ekranına gönderir.
        if ($user !== null && TwillRoutes::isTwillRequest()) {
            abort_unless($this->authorized($user, $request), 403);
        }

        return $next($request);
    }

    private function authorized(User $user, Request $request): bool
    {
        $name = str($request->route()?->getName() ?? '')->after('twill.');
        $group = (string) $name->before('.');

        if (isset(self::MODULES[$group])) {
            return $this->module($user, $request, $group, (string) $name->afterLast('.'));
        }

        return match ($group) {
            // Twill'in giriş, çıkış ve şifre uçları ile kullanıcının kendi profili.
            '', 'login', 'login-2fa', 'logout', 'password', 'impersonate', 'icons', 'dashboard' => true,
            // Kullanıcı kuralları Twill'in kendi kapılarında: yönetici olmayan yalnızca kendi profilini açar.
            'users' => $this->access->allows($user, PanelArea::Administration, PanelAction::Edit)
                || in_array((string) $name, ['users.edit', 'users.update'], true) && (int) $request->route('user') === $user->id,
            'media-library' => $this->access->allowsAny($user, $request->isMethod('GET') ? PanelAction::View : PanelAction::Edit),
            'blocks', 'search' => $this->access->allows($user, PanelArea::Content, PanelAction::View),
            'onizleme' => $this->access->allowsAny($user, PanelAction::View),
            'kutuphane' => $this->access->allows($user, PanelArea::Appearance, $request->isMethod('GET') ? PanelAction::View : PanelAction::Edit),
            'ayar' => $this->section($user, $request, (string) $name->after('.')),
            'tercih-kayitlari' => $this->access->allows($user, PanelArea::Privacy, $request->isMethod('GET') ? PanelAction::View : PanelAction::Publish),
            'api-anahtarlari', 'bildirimler' => $this->access->allows($user, PanelArea::Administration, PanelAction::Edit),
            'eposta-dene' => $this->access->allows($user, PanelArea::Forms, PanelAction::Edit),
            'baglanti-sina' => $this->access->allows($user, PanelArea::Integrations, PanelAction::Edit),
            default => $this->access->allows($user, PanelArea::Administration, PanelAction::Edit),
        };
    }

    private function section(User $user, Request $request, string $route): bool
    {
        $action = match ($route) {
            'edit', 'yayin', 'surum' => PanelAction::View,
            'update', 'taslak-sil', 'varsayilan', 'duzelt', 'gizli-sil' => PanelAction::Edit,
            'yayimla' => PanelAction::Publish,
            'geri-al' => PanelAction::Restore,
        };

        return $this->access->allows($user, $this->sections->find((string) $request->route('section'))->area(), $action);
    }

    private function module(User $user, Request $request, string $module, string $route): bool
    {
        [$area, $model] = self::MODULES[$module];
        $saveType = (string) $request->input('cmsSaveType');
        $ids = array_filter([$request->route(rtrim($module, 's')), $request->input('id'), ...explode(',', (string) $request->input('ids'))], 'is_numeric');
        $live = fn () => $ids !== [] && $model::withTrashed()->whereKey($ids)->where('published', true)->exists();

        $needed = match ($route) {
            'index', 'browser', 'preview', 'show', 'additionalTableActions', 'tags' => [PanelAction::View],
            'edit', 'create' => [PanelAction::View],
            'restoreRevision' => [PanelAction::Restore],
            'publish', 'bulkPublish' => [PanelAction::Publish],
            // Taslak sürüm ayrı durur ve siteyi değiştirmez; yayındaki kaydı güncellemek yayımlamaktır.
            'store', 'update' => [PanelAction::Edit,
                ...(str_starts_with($saveType, 'restore') ? [PanelAction::Restore] : []),
                ...(! str_starts_with($saveType, 'draft-revision') && ($request->boolean('published') || $live()) ? [PanelAction::Publish] : [])],
            'destroy', 'bulkDelete', 'restore', 'bulkRestore', 'forceDelete', 'bulkForceDelete' => [PanelAction::Edit, ...($live() ? [PanelAction::Publish] : [])],
            default => [PanelAction::Edit, PanelAction::Publish],
        };

        return collect($needed)->every(fn (PanelAction $action) => $this->access->allows($user, $area, $action));
    }
}
