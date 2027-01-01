<?php

namespace App\Http\Controllers\Twill;

use App\Api\Scope;
use App\Models\ApiKey;
use App\Settings\Publisher;
use App\Settings\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/** API ve MCP anahtarları. Yalnızca kullanıcıları yönetebilen kişi açar ve iptal eder. */
class ApiKeyController
{
    private const DAYS = ['30' => '30 gün', '90' => '90 gün', '365' => '1 yıl', '' => 'Süresiz'];

    public function index(Settings $settings): View
    {
        return $this->screen($settings);
    }

    /** Anahtar yalnızca bu yanıtta görünür; oturuma veya kayda yazılmaz. */
    public function store(Request $request, Settings $settings, Publisher $publisher): Response
    {
        $data = $request->validate([
            'ad' => ['required', 'string', 'max:80'],
            'izinler' => ['required', 'array'],
            'izinler.*' => [Rule::enum(Scope::class)],
            'sure' => ['nullable', Rule::in(array_filter(array_keys(self::DAYS)))],
        ], [], ['ad' => __('Anahtarın adı'), 'izinler' => __('İzinler'), 'sure' => __('Süre')]);

        [$key, $plain] = ApiKey::issue($request->user('twill_users'), $data['ad'], $data['izinler'], isset($data['sure']) ? (int) $data['sure'] : null);
        $publisher->log('api', 'anahtar-ac', [$key->name]);

        return response($this->screen($settings, $plain))->header('Cache-Control', 'no-store');
    }

    public function revoke(int $key, Publisher $publisher): RedirectResponse
    {
        $record = ApiKey::query()->whereNull('revoked_at')->findOrFail($key);
        $record->update(['revoked_at' => now()]);
        $publisher->log('api', 'anahtar-iptal', [$record->name]);

        return redirect()->route('twill.api-anahtarlari.index')->with('durum', __('":name" anahtarı iptal edildi. Bu anahtarla bağlanan yazılım artık erişemez.', ['name' => $record->name]));
    }

    private function screen(Settings $settings, ?string $plain = null): View
    {
        return view('panel.api-keys', [
            'keys' => ApiKey::query()->with('owner')->orderByRaw('revoked_at is not null')->latest('id')->limit(200)->get(),
            'api' => $settings->live('api')['api_enabled'],
            'mcp' => $settings->live('api')['mcp_enabled'],
            // İlk anahtarda okuma ve taslak yazma işaretli gelir; yayımlama iznini yönetici kendisi verir.
            'suggested' => [Scope::ReadContent->value, Scope::WriteContent->value],
            'scopes' => Scope::cases(),
            'days' => array_map(__(...), self::DAYS),
            'plain' => $plain,
        ]);
    }
}
