<?php

namespace App\Http\Middleware;

use A17\Twill\Facades\TwillRoutes;
use A17\Twill\Models\User;
use App\Assistant\Assistant;
use App\Enums\PanelAction;
use App\Enums\PanelArea;
use App\Models\Article;
use App\Models\Entry;
use App\Models\Form;
use App\Models\Page;
use App\Models\Redirect;
use App\Models\Term;
use App\Models\Type;
use App\Panel\PanelAccess;
use App\Panel\ProtectAccounts;
use App\Settings\SectionRegistry;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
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
        'entries' => [PanelArea::Content, Entry::class],
        'terms' => [PanelArea::Content, Term::class],
        'types' => [PanelArea::General, Type::class],
    ];

    /** Yetki kararını veren alanlar. Twill bunları adresten de okur; karar ile işlem aynı değere baksın. */
    private const DECISIVE = ['id', 'ids', 'published', 'publish', 'active', 'cmsSaveType', 'role', 'role_id'];

    public function __construct(private readonly PanelAccess $access, private readonly SectionRegistry $sections, private readonly ProtectAccounts $accounts, private readonly Assistant $assistant) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('twill_users')->user();

        // Oturumu olmayanı Twill giriş ekranına gönderir.
        if ($user !== null && TwillRoutes::isTwillRequest()) {
            $this->refuseAmbiguous($request);
            abort_unless($this->authorized($user, $request), 403);

            // Toplu işlem model olayı üretmez; son yönetici denetimi burada yapılır.
            if ($request->routeIs('twill.users.bulkPublish') && ! $request->boolean('publish')) {
                $this->accounts->ensureAnother(array_map(intval(...), explode(',', (string) $request->input('ids'))));
            }
        }

        return $next($request);
    }

    private function refuseAmbiguous(Request $request): void
    {
        if ($request->isMethod('GET')) {
            return;
        }

        abort_if(array_intersect_key($request->query->all(), array_flip(self::DECISIVE)) !== [], 400);

        // "5abc" burada kayıt sayılmaz ama veritabanında 5 ile eşleşir.
        foreach (['id' => '/^\d+$/', 'ids' => '/^\d+(,\d+)*$/'] as $field => $format) {
            $value = $request->input($field);
            abort_unless($value === null || is_scalar($value) && preg_match($format, (string) $value), 400);
        }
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
            '', 'login', 'giris-dogrula', 'logout', 'password', 'impersonate', 'icons', 'dashboard' => true,
            // Herkes kendi hesabını korur; başkasınınkini yalnızca yönetici sıfırlar.
            'iki-asama' => (string) $name !== 'iki-asama.reset' || $this->access->allows($user, PanelArea::Administration, PanelAction::Edit),
            // Kullanıcı kuralları Twill'in kendi kapılarında: yönetici olmayan yalnızca kendi profilini açar.
            'users' => $this->access->allows($user, PanelArea::Administration, PanelAction::Edit)
                || in_array((string) $name, ['users.edit', 'users.update'], true) && (int) $request->route('user') === $user->id,
            'media-library', 'file-library' => $this->access->allowsAny($user, $request->isMethod('GET') ? PanelAction::View : PanelAction::Edit),
            'blocks', 'search' => $this->access->allows($user, PanelArea::Content, PanelAction::View),
            'onizleme' => $this->access->allowsAny($user, PanelAction::View),
            'kutuphane' => $this->access->allows($user, PanelArea::Appearance, $request->isMethod('GET') ? PanelAction::View : PanelAction::Edit),
            'ayar' => $this->section($user, $request, (string) $name->after('.')),
            'tercih-kayitlari' => $this->access->allows($user, PanelArea::Privacy, $request->isMethod('GET') ? PanelAction::View : PanelAction::Publish),
            'bulunamayanlar' => $this->access->allows($user, PanelArea::Seo, $request->isMethod('GET') ? PanelAction::View : PanelAction::Publish),
            'yanitlar' => $this->access->allows($user, PanelArea::Entries, $request->isMethod('GET') ? PanelAction::View : PanelAction::Edit),
            'api-anahtarlari', 'bildirimler', 'eposta-dene', 'yapay-zeka-dene', 'yedekler', 'sifirla', 'wordpress' => $this->access->allows($user, PanelArea::Administration, PanelAction::Edit),
            'yapay-zeka' => $this->assistant->allows($user),
            'baglanti-sina' => $this->access->allows($user, PanelArea::Integrations, PanelAction::Edit),
            default => $this->access->allows($user, PanelArea::Administration, PanelAction::Edit),
        };
    }

    private function section(User $user, Request $request, string $route): bool
    {
        $action = match ($route) {
            'edit', 'yayin', 'surum' => PanelAction::View,
            'update' => $request->input('cmsSaveType') === 'yayinla' ? PanelAction::Publish : PanelAction::Edit,
            'taslak-sil', 'varsayilan', 'duzelt' => PanelAction::Edit,
            // Silinen parola yayında da kullanılamaz; siteyi değiştirir.
            'yayimla', 'gizli-sil' => PanelAction::Publish,
            'geri-al' => PanelAction::Restore,
        };

        return $this->access->allows($user, $this->sections->find((string) $request->route('section'))->area(), $action);
    }

    private function module(User $user, Request $request, string $module, string $route): bool
    {
        [$area, $model] = self::MODULES[$module];
        $saveType = (string) $request->input('cmsSaveType');
        $record = $request->route(Str::singular($module));
        abort_unless($record === null || ctype_digit((string) $record), 404);
        $ids = array_filter([$record, $request->input('id'), ...explode(',', (string) $request->input('ids'))], 'is_numeric');
        // "01" gibi değerleri veritabanı da "yayında" sayar.
        $goesLive = $saveType === 'yayinla' || ! in_array($request->input('published'), [null, false, 0, '0', '', 'false'], true);
        $live = fn () => $ids !== [] && $model::withTrashed()->whereKey($ids)->where('published', true)->exists();

        $needed = match ($route) {
            'index', 'browser', 'preview', 'show', 'additionalTableActions', 'tags' => [PanelAction::View],
            'edit', 'create' => [PanelAction::View],
            'restoreRevision' => [PanelAction::Restore],
            'publish', 'bulkPublish' => [PanelAction::Publish],
            // Kopya taslak olarak açılır.
            'duplicate' => [PanelAction::Edit],
            // Taslak sürüm ayrı durur ve siteyi değiştirmez; yayındaki kaydı güncellemek yayımlamaktır.
            'store', 'update' => [PanelAction::Edit,
                ...(str_starts_with($saveType, 'restore') ? [PanelAction::Restore] : []),
                ...(! ($route === 'update' && str_starts_with($saveType, 'draft-revision')) && ($goesLive || $live()) ? [PanelAction::Publish] : [])],
            'destroy', 'bulkDelete', 'restore', 'bulkRestore', 'forceDelete', 'bulkForceDelete' => [PanelAction::Edit, ...($live() ? [PanelAction::Publish] : [])],
            default => [PanelAction::Edit, PanelAction::Publish],
        };

        return collect($needed)->every(fn (PanelAction $action) => $this->access->allows($user, $area, $action));
    }
}
