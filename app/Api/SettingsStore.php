<?php

namespace App\Api;

use App\Enums\PanelAction;
use App\Panel\EditGuard;
use App\Settings\Field;
use App\Settings\Publisher;
use App\Settings\Section;
use App\Settings\SectionRegistry;
use App\Settings\Settings;
use Illuminate\Support\Facades\Validator;

/** Ayar bölümleri. Yalnızca taslak yazılır; yayına almak panelde bir kişinin işidir. */
class SettingsStore
{
    public function __construct(
        private readonly SectionRegistry $sections,
        private readonly Settings $settings,
        private readonly Publisher $publisher,
        private readonly Access $access,
    ) {}

    public function list(): array
    {
        return ['items' => collect($this->sections->all())
            ->filter(fn (Section $section) => $section->area()->delegable() && $this->access->allows(Scope::ReadSettings, PanelAction::View, $section->area()))
            ->map(fn (Section $section, string $key) => ['section' => $key, 'title' => $section->title(), 'description' => $section->description(), 'has_draft' => $this->settings->draft($key) !== null])
            ->values()->all()];
    }

    public function get(array $input): array
    {
        $section = $this->find($input, Scope::ReadSettings, PanelAction::View);
        $key = $section->key();

        return [
            'section' => $key, 'title' => $section->title(), 'version' => EditGuard::version("ayar:$key"),
            'fields' => array_values(array_map($this->field(...), $this->open($section))),
            'live' => array_intersect_key($this->settings->live($key), $this->open($section)),
            'draft' => ($draft = $this->settings->draft($key)) === null ? null : array_intersect_key($draft, $this->open($section)),
        ];
    }

    public function draft(array $input): array
    {
        $section = $this->find($input, Scope::DraftSettings, PanelAction::Edit);
        $key = $section->key();
        $data = Validator::validate($input, ['version' => ['required', 'integer'], 'values' => ['required', 'array']]);

        return EditGuard::exclusive("ayar:$key", fn () => $this->write($section, $key, $data));
    }

    private function write(Section $section, string $key, array $data): array
    {
        $this->settings->reload();
        abort_if((int) $data['version'] !== EditGuard::version("ayar:$key"), 409, __('Ayarlar siz okuduktan sonra değişti. Yeniden okuyup değişikliği güncel hâline uygulayın.'));

        $open = $this->open($section);

        if ($unknown = array_diff_key($data['values'], $open)) {
            abort(422, __('Bu bölümde değiştirilebilir böyle bir alan yok: :unknown', ['unknown' => implode(', ', array_keys($unknown))]));
        }

        $content = $data['values'] + ($this->settings->draft($key) ?? $this->settings->live($key));
        $secrets = array_filter($section->fields(), fn (Field $field) => $field->type === 'secret');
        $section->validator(array_diff_key($content, $secrets))->validate();
        $this->publisher->saveDraft($key, $content);
        EditGuard::touch("ayar:$key");

        return $this->get(['section' => $key]) + [
            'problems' => array_column($this->publisher->problems([$key]), 'message'),
            'publish_url' => route('twill.ayar.yayin', $key),
        ];
    }

    private function find(array $input, Scope $scope, PanelAction $action): Section
    {
        $key = Validator::validate($input, ['section' => ['required', 'string']])['section'];
        $section = $this->sections->all()[$key] ?? null;
        abort_if($section === null || ! $section->area()->delegable(), 404, __('Böyle bir ayar bölümü yok veya API ile açılmaz.'));
        $this->access->require($scope, $action, $section->area());

        return $section;
    }

    /** Gizli değerler ve görsel kırpmaları API'ye kapalıdır. @return array<string, Field> */
    private function open(Section $section): array
    {
        return array_filter($section->fields(), fn (Field $field) => ! in_array($field->type, ['secret', 'media'], true));
    }

    private function field(Field $field): array
    {
        return array_filter([
            'name' => $field->name, 'label' => $field->label, 'type' => $field->type, 'translatable' => $field->translatable,
            'options' => in_array($field->type, ['select', 'choices'], true) && count($field->options()) <= 60 ? $field->options() : null,
            'fields' => array_map($this->field(...), $field->fields),
        ]);
    }
}
