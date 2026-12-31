<?php

namespace App\Http\Controllers\Front;

use App\Settings\ConsentPolicy;
use App\Settings\ConsentServices;
use App\Settings\Sections\Privacy;
use App\Settings\Settings;
use App\Site\Site;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Ziyaretçinin çerez kararını asgari veriyle kaydeder ve tercih çerezini yazar.
 * IP, tarayıcı bilgisi veya sayfa adresi kaydedilmez. Panelde kayıt ekleyen ya da
 * değiştiren bir uç yoktur; izin yalnızca buradan, ziyaretçinin isteğiyle doğar.
 */
class ConsentController
{
    public function __invoke(Request $request, Site $site, Settings $settings, ConsentServices $services, ConsentPolicy $policy): JsonResponse
    {
        abort_unless($this->sameOrigin($request), 403);

        $optional = array_values(array_unique(array_merge(...array_column($services->active(), 'categories'))));
        $data = $request->validate([
            'surum' => ['required', 'string', 'max:40'],
            'kategoriler' => ['present', 'array', 'max:20'],
            'kategoriler.*' => ['string', 'distinct', 'max:30'],
            'dil' => ['required', 'string', 'max:10'],
            'no' => ['nullable', 'uuid'],
        ]);

        // Sayfa açıkken servisler değiştiyse ziyaretçi neye izin verdiğini görmemiştir.
        abort_unless($data['surum'] === $policy->version() && array_diff($data['kategoriler'], $optional) === [], 409);

        $granted = array_values(array_intersect($optional, $data['kategoriler']));
        $action = match (true) {
            $granted === [] => 'ret',
            count($granted) === count($optional) => 'kabul',
            default => 'secim',
        };

        $privacy = $settings->live('gizlilik');
        $days = $privacy[$granted === [] ? 'reject_days' : 'consent_days'];
        $uuid = $data['no'] ?? (string) Str::uuid();
        $now = now();

        DB::table('consent_records')->insert([
            'uuid' => $uuid, 'action' => $action, 'categories' => json_encode($granted), 'policy' => $policy->version(),
            'locale' => in_array($data['dil'], $site->locales(), true) ? $data['dil'] : $site->defaultLocale(),
            'decided_at' => $now, 'expires_at' => $now->copy()->addDays($days),
        ]);

        // Cron gerekmesin diye süresi dolan kayıtlar yeni kayıtla birlikte silinir.
        DB::table('consent_records')->where('decided_at', '<', $now->copy()->subDays($privacy['record_days']))->limit(200)->delete();

        $choice = ['v' => $policy->version(), 'k' => $granted, 't' => $now->timestamp, 's' => $now->copy()->addDays($days)->timestamp, 'n' => $uuid];

        // Çerez sunucudan yazılır: bazı tarayıcılar betiğin yazdığını yedi günde siler.
        return response()->json($choice)->header('Cache-Control', 'no-store')->withCookie(cookie(
            Privacy::preferenceCookie($site), json_encode($choice), $days * 1440, '/', null, $request->isSecure(), false, false, 'lax',
        ));
    }

    private function sameOrigin(Request $request): bool
    {
        $origin = $request->headers->get('Origin');

        return $request->isJson() && ($origin === null
            ? $request->headers->get('Sec-Fetch-Site') === 'same-origin'
            : parse_url($origin, PHP_URL_HOST) === $request->getHost());
    }
}
