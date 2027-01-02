<?php

namespace App\Http\Controllers\Twill;

use App\Design\DesignRegistry;
use App\Design\Family;
use App\Enums\PanelAction;
use App\Enums\PanelArea;
use App\Forms\Upload;
use App\Models\Article;
use App\Models\Entry;
use App\Models\Form;
use App\Models\FormEntry;
use App\Models\Page;
use App\Models\SettingLog;
use App\Newsletter\Newsletter;
use App\Panel\TwoFactor;
use App\Settings\ConsentServices;
use App\Settings\MailTransport;
use App\Settings\Section;
use App\Settings\SectionRegistry;
use App\Settings\Settings;
use App\Site\Release;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Panelin açılış ekranı: temanın, araçların ve bekleyen işlerin özeti. */
class OverviewController
{
    public function __invoke(Request $request, Settings $settings, SectionRegistry $sections, DesignRegistry $designs, ConsentServices $services, MailTransport $mail, TwoFactor $twoFactor): View
    {
        $user = $request->user('twill_users');
        $sees = fn (PanelArea $area, PanelAction $action = PanelAction::View) => $user->can('panel', [$area, $action]);
        $visible = array_filter($sections->all(), fn (Section $section) => $sees($section->area()));
        $on = fn (bool $state) => mb_ucfirst($state ? __('açık') : __('kapalı'));
        $edit = fn (string $key) => route('twill.ayar.edit', $key);
        $look = $settings->live('gorunum');
        $name = fn (Family $family, string $id) => $designs->find($family, $id)['name'] ?? __('Bulunamadı');
        $services = array_map(fn (array $service) => $service['label'].(ConsentServices::missing($service, $settings->live('gizlilik')) === [] ? '' : ' ('.__('eksik bilgi var').')'), $services->opened($settings->live('entegrasyonlar')));
        $newsletter = $settings->live('entegrasyonlar');
        $forms = $sees(PanelArea::Forms) ? Form::query()->where('published', true)->get() : collect();

        $groups = array_filter([
            'Hesabınız' => [[__('İki aşamalı giriş'), $on($twoFactor->enabled($user)), route('twill.iki-asama.index')]],
            'Görünüm' => $sees(PanelArea::Appearance) ? [
                [__('Üst menü'), $name(Family::Header, $look['header']), $edit('gorunum')],
                [__('Alt bilgi'), $name(Family::Footer, $look['footer']), $edit('gorunum')],
                [__('Varsayılan açılış alanı'), $name(Family::Hero, $look['hero_default']), $edit('gorunum')],
                [__('Varsayılan haber görünümü'), $name(Family::Card, $look['card_default']), $edit('gorunum')],
            ] : null,
            'Site araçları' => $sees(PanelArea::Tools) ? collect($sections->area(PanelArea::Tools))
                ->map(fn (Section $section, string $key) => [$section->title(), $on($settings->live($key)['enabled']), $edit($key)])->values()->all() : null,
            'Gizlilik ve servisler' => $sees(PanelArea::Privacy) || $sees(PanelArea::Integrations) ? array_values(array_filter([
                $sees(PanelArea::Privacy) ? [__('Çerez bildirimi'), $on($settings->live('gizlilik')['enabled']), $edit('gizlilik')] : null,
                $sees(PanelArea::Integrations) ? [__('İzin isteyen servisler'), $services === [] ? __('Açık servis yok') : implode(', ', $services), $edit('entegrasyonlar')] : null,
                $sees(PanelArea::Integrations) ? [__('Bülten servisi'), $sections->find('entegrasyonlar')->fields()['newsletter_provider']->describe($newsletter['newsletter_provider']).(Newsletter::missing($newsletter) === null ? '' : ' ('.__('eksik bilgi var').')'), $edit('entegrasyonlar')] : null,
            ])) : null,
            'Site' => array_values(array_filter([
                $sees(PanelArea::General) ? [__('Durum'), $settings->live('genel')['maintenance'] ? __('Bakım modunda') : __('Yayında'), $edit('genel')] : null,
                $sees(PanelArea::Seo) ? [__('Arama motorları'), $settings->live('seo')['indexable'] ? __('Siteyi dizine ekleyebilir') : __('Siteyi dizine eklemesi istenmiyor'), $edit('seo')] : null,
                $sees(PanelArea::Forms) ? [__('Form bildirimleri'), $forms->contains(fn (Form $form) => $form->recipientList() === []) ? __('Alıcısı olmayan form var') : (($service = $mail->service()) ? __(':service ile', ['service' => $service]) : ($mail->ready() ? __('Sunucu ayarıyla') : __('E-posta hesabı tanımlı değil'))), route('twill.forms.index')] : null,
                $sees(PanelArea::Entries) ? [__('Form yanıtları'), __(':count yeni', ['count' => FormEntry::query()->whereNull('read_at')->count()]), route('twill.yanitlar.index')] : null,
                $sees(PanelArea::Content) ? [__('Yayındaki içerik'), __(':pages sayfa, :articles haber ve duyuru', ['pages' => Page::query()->where('published', true)->count(), 'articles' => Article::query()->where('published', true)->count()]), route('twill.pages.index')] : null,
            ])),
        ]);

        return view('panel.overview', [
            'name' => $settings->live('genel')['name'],
            'groups' => $groups,
            'adds' => $sees(PanelArea::Content, PanelAction::Edit),
            'recent' => $sees(PanelArea::Content) ? $this->recent() : [],
            'drafts' => array_intersect_key($visible, array_flip($settings->drafts())),
            'mailMissing' => $sees(PanelArea::Administration) && ! $mail->ready(),
            // Panelin yükleme sınırı 16 MB'dir; hosting daha azına izin veriyorsa yönetici bilsin.
            'uploadLimit' => $sees(PanelArea::Administration) && ($limit = Upload::server()) < 16 ? $limit : null,
            'reviewNeeded' => $sees(PanelArea::Privacy) && ! $settings->live('gizlilik')['reviewed'],
            'unsent' => $sees(PanelArea::Entries) ? FormEntry::query()->whereNull('read_at')->where('mailed', false)->count() : 0,
            'log' => SettingLog::query()->whereIn('section', array_keys($visible))->latest('id')->limit(8)->get(),
            'titles' => array_map(fn (Section $section) => $section->title(), $sections->all()),
            'release' => Release::current(),
        ]);
    }

    /** En son düzenlenen sayfa ve haberler; yönetici kaldığı yerden devam eder. */
    private function recent(): array
    {
        $latest = fn (string $model) => $model::query()->with('translations')->latest('updated_at')->limit(6)->get()->toBase();

        return $latest(Page::class)->merge($latest(Article::class))->merge($latest(Entry::class)->filter(fn (Entry $entry) => $entry->type !== null))->sortByDesc('updated_at')->take(6)->map(fn (Page|Article|Entry $item) => [
            'title' => $item->title ?: $item->translations->pluck('title')->filter()->first() ?: __('Başlıksız'),
            'kind' => match (true) {
                $item instanceof Page => __('Sayfa'), $item instanceof Article => __('Haber'), default => $item->type->entryName(),
            },
            'live' => (bool) $item->published,
            'at' => $item->updated_at,
            'url' => route('twill.'.$item->getTable().'.edit', $item->id),
        ])->values()->all();
    }
}
