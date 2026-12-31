<?php

namespace App\Http\Controllers\Twill;

use App\Settings\Publisher;
use App\Settings\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Ziyaretçi tercih kayıtları. Yalnızca okunur; karar ekleyen veya değiştiren bir işlem yoktur. */
class ConsentRecordController
{
    public const ACTIONS = ['kabul' => 'Tümüne izin', 'ret' => 'Ret', 'secim' => 'Seçimli izin'];

    public function index(Request $request, Settings $settings): View
    {
        $number = $request->query('no');
        $days = $settings->live('gizlilik')['record_days'];

        return view('panel.consents', [
            'records' => DB::table('consent_records')->when(is_string($number) && $number !== '', fn ($query) => $query->where('uuid', $number))
                ->orderByDesc('id')->paginate(50)->withQueryString(),
            'totals' => DB::table('consent_records')->where('decided_at', '>=', now()->subDays(30))->selectRaw('action, count(*) as total')->groupBy('action')->pluck('total', 'action'),
            'names' => collect($settings->live('gizlilik')['categories'])->mapWithKeys(fn (array $category) => [$category['slug'] => $category['name'][config('site.default_locale')] ?? $category['slug']]),
            'number' => is_string($number) ? $number : '',
            'days' => $days,
            'expired' => $this->expired($days)->count(),
        ]);
    }

    public function purge(Settings $settings, Publisher $publisher): RedirectResponse
    {
        $count = $this->expired($settings->live('gizlilik')['record_days'])->delete();
        $publisher->log('gizlilik', 'kayit-sil', [__(':count kayıt', ['count' => $count])]);

        return redirect()->route('twill.tercih-kayitlari.index')->with('durum', __('Saklama süresi dolan :count kayıt silindi.', ['count' => $count]));
    }

    private function expired(int $days): Builder
    {
        return DB::table('consent_records')->where('decided_at', '<', now()->subDays($days));
    }
}
