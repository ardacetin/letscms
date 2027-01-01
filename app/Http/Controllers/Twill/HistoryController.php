<?php

namespace App\Http\Controllers\Twill;

use A17\Twill\Models\User;
use App\Models\SettingLog;
use App\Settings\Section;
use App\Settings\SectionRegistry;
use App\Support\SiteTime;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

/** Ayarlarda ve içerikte kimin ne zaman ne yaptığı, tek listede. Değerler değil, alan adları görünür. */
class HistoryController
{
    private const EVENTS = [
        'created' => 'Eklendi', 'updated' => 'Güncellendi', 'deleted' => 'Çöpe taşındı', 'published' => 'Yayımlandı',
        'unpublished' => 'Yayından kaldırıldı', 'restored' => 'Geri getirildi', 'destroyed' => 'Kalıcı olarak silindi', 'duplicated' => 'Kopyalandı',
    ];

    private const TYPES = ['pages' => 'Sayfa', 'articles' => 'Haber veya duyuru', 'entries' => 'İçerik türü kaydı', 'terms' => 'Kategori', 'types' => 'İçerik türü', 'forms' => 'Form', 'redirects' => 'Yönlendirme'];

    /** Oturum açmadan yapılan işlemler (kurulum, zamanı gelen silme). */
    private const SYSTEM = 'sistem';

    public function __invoke(Request $request, SectionRegistry $sections): View
    {
        $users = User::withTrashed()->orderBy('name')->get(['id', 'name', 'email', 'deleted_at'])->keyBy('id');
        $areas = [
            'ayar' => array_map(fn (Section $section) => $section->title(), $sections->all()) + ['wordpress' => __('WordPress\'ten aktar')],
            'icerik' => array_map(__(...), self::TYPES),
        ];
        $actions = ['ayar' => array_map(__(...), SettingLog::ACTIONS), 'icerik' => array_map(__(...), self::EVENTS)];
        $user = $this->text($request, 'kullanici');
        $filter = array_filter([
            'kullanici' => $user === self::SYSTEM || $users->has((int) $user) ? $user : '',
            'islem' => $this->known($request, 'islem', $actions),
            'bolum' => $this->known($request, 'bolum', $areas),
            'baslangic' => $this->day($request, 'baslangic')?->format('Y-m-d'),
            'bitis' => $this->day($request, 'bitis')?->format('Y-m-d'),
        ]);

        return view('panel.history', [
            'entries' => $this->entries($request, $filter),
            'filter' => $filter,
            'users' => $users,
            'system' => self::SYSTEM,
            'areas' => $areas,
            'actions' => $actions,
        ]);
    }

    private function entries(Request $request, array $filter): LengthAwarePaginator
    {
        $settings = SettingLog::query()->toBase()->select('id', 'created_at')->selectRaw("'ayar' as kind");
        $contents = Activity::query()->toBase()->select('id', 'created_at')->selectRaw("'icerik' as kind")->whereIn('subject_type', array_keys(self::TYPES));
        $this->narrow($settings, 'ayar', $filter, ['kullanici' => 'user_id', 'islem' => 'action', 'bolum' => 'section'], $request);
        $this->narrow($contents, 'icerik', $filter, ['kullanici' => 'causer_id', 'islem' => 'description', 'bolum' => 'subject_type'], $request);

        $page = $settings->unionAll($contents)->orderByDesc('created_at')->orderByDesc('id')->paginate(40, pageName: 'sayfa')->withQueryString();
        $ids = $page->getCollection()->groupBy('kind')->map->pluck('id');
        $rows = [
            'ayar' => SettingLog::query()->findMany($ids['ayar'] ?? [])->keyBy('id'),
            'icerik' => Activity::query()->with('subject')->findMany($ids['icerik'] ?? [])->keyBy('id'),
        ];

        return $page->setCollection($page->getCollection()->map(fn (object $row) => $rows[$row->kind][$row->id] ?? null)->filter()->values());
    }

    /** @param array<string, string> $columns süzgeç => sütun */
    private function narrow(Builder $query, string $kind, array $filter, array $columns, Request $request): void
    {
        if (isset($filter['kullanici'])) {
            $filter['kullanici'] === self::SYSTEM ? $query->whereNull($columns['kullanici']) : $query->where($columns['kullanici'], (int) $filter['kullanici']);
        }

        foreach (['islem', 'bolum'] as $name) {
            if (isset($filter[$name])) {
                [$of, $value] = explode(':', $filter[$name], 2);
                $of === $kind ? $query->where($columns[$name], $value) : $query->whereRaw('1 = 0');
            }
        }

        $from = $this->day($request, 'baslangic');
        $to = $this->day($request, 'bitis');
        $from === null ?: $query->where('created_at', '>=', $from->setTimezone(config('app.timezone')));
        $to === null ?: $query->where('created_at', '<', $to->addDay()->setTimezone(config('app.timezone')));
    }

    /** Seçenekler arasında olmayan değer yok sayılır. @param array<string, array<string, string>> $groups */
    private function known(Request $request, string $name, array $groups): string
    {
        $value = $this->text($request, $name);

        return isset($groups[Str::before($value, ':')][Str::after($value, ':')]) ? $value : '';
    }

    /** Günler sitenin saat dilimine göre başlar. */
    private function day(Request $request, string $name): ?Carbon
    {
        $value = $this->text($request, $name);

        return Carbon::hasFormat($value, 'Y-m-d') ? Carbon::createFromFormat('!Y-m-d', $value, SiteTime::zone()) : null;
    }

    private function text(Request $request, string $name): string
    {
        $value = $request->query($name);

        return is_string($value) ? $value : '';
    }
}
