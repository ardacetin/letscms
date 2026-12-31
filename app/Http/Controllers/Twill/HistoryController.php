<?php

namespace App\Http\Controllers\Twill;

use App\Models\SettingLog;
use App\Settings\Section;
use App\Settings\SectionRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;

/** Ayarlarda ve içerikte kimin ne zaman ne yaptığı. Değerler değil, alan adları görünür. */
class HistoryController
{
    private const EVENTS = [
        'created' => 'ekledi', 'updated' => 'güncelledi', 'deleted' => 'çöpe taşıdı', 'published' => 'yayımladı',
        'unpublished' => 'yayından kaldırdı', 'restored' => 'geri getirdi', 'destroyed' => 'kalıcı olarak sildi', 'duplicated' => 'kopyaladı',
    ];

    private const TYPES = ['pages' => 'Sayfa', 'articles' => 'Haber veya duyuru', 'forms' => 'Form', 'redirects' => 'Yönlendirme'];

    public function __invoke(Request $request, SectionRegistry $sections): View
    {
        $titles = array_map(fn (Section $section) => $section->title(), $sections->all());
        $chosen = $request->query('bolum');

        return view('panel.history', [
            'titles' => $titles,
            'chosen' => is_string($chosen) && isset($titles[$chosen]) ? $chosen : '',
            'log' => SettingLog::query()->when(is_string($chosen) && isset($titles[$chosen]), fn ($query) => $query->where('section', $chosen))
                ->latest('id')->paginate(40, pageName: 'ayar')->withQueryString(),
            'activities' => Activity::query()->with('causer', 'subject')->whereIn('subject_type', array_keys(self::TYPES))->latest('id')->paginate(40, pageName: 'icerik')->withQueryString(),
            'events' => array_map(__(...), self::EVENTS),
            'types' => array_map(__(...), self::TYPES),
        ]);
    }
}
