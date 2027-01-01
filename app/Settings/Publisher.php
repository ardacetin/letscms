<?php

namespace App\Settings;

use A17\Twill\Models\User;
use App\Models\SettingLog;
use App\Models\SettingSection;
use App\Models\SettingVersion;
use App\Repositories\SettingSectionRepository;
use App\Webhook\Outbox;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Ayar bölümlerinin taslak, yayın, sürüm ve geri alma işlemleri.
 *
 * Canlı görünümü yalnızca publish() değiştirir. Geri alma, eski sürümü taslağa
 * getirir; yayına almak yine publish() ile ve yeni bir sürüm numarasıyla olur.
 */
class Publisher
{
    public function __construct(
        private readonly SectionRegistry $registry,
        private readonly Settings $settings,
        private readonly Runtime $runtime,
        private readonly SettingSectionRepository $repository,
    ) {}

    public function saveDraft(string $key, array $content, string $action = 'taslak'): void
    {
        $section = $this->registry->find($key);
        $live = $this->settings->live($key);
        $previous = $this->settings->draft($key) ?? $live;
        $content = $section->protect($previous, $section->normalized($content));
        $changes = $section->changes($previous, $content);

        // Yayındakiyle aynı olan taslak tutulmaz.
        $this->write($key, ['draft' => $section->changes($live, $content) === [] ? null : $content]);

        if ($changes !== [] || $action !== 'taslak') {
            $this->log($key, $action, array_column($changes, 'label'));
        }
    }

    public function discardDraft(string $key): void
    {
        $this->write($key, ['draft' => null]);
        $this->log($key, 'taslak-sil');
    }

    public function restoreDefaults(string $key): void
    {
        $this->saveDraft($key, $this->registry->find($key)->defaults(), 'varsayilan');
    }

    public function restoreVersion(string $key, int $number): void
    {
        $version = SettingVersion::query()->where(['section' => $key, 'number' => $number])->firstOrFail();
        $this->saveDraft($key, $version->content, 'geri-al');
    }

    /** Taslakla yayındaki hâl arasındaki farklar. */
    public function pending(string $key): array
    {
        $draft = $this->settings->draft($key);

        return $draft === null ? [] : $this->registry->find($key)->changes($this->settings->live($key), $draft);
    }

    /**
     * Verilen bölümler birlikte yayımlansaydı çıkacak sorunlar.
     *
     * @param  list<string>  $keys
     * @return list<Problem>
     */
    public function problems(array $keys): array
    {
        $all = $this->candidate($keys);
        $problems = [];

        foreach ($keys as $key) {
            $section = $this->registry->find($key);
            // Gizli alanda değer değil kayıt numarası durur; metni kaydedilirken doğrulandı.
            $secrets = array_filter($section->fields(), fn (Field $field) => $field->type === 'secret');
            $validator = $section->validator(array_diff_key($all($key), $secrets));

            foreach ($validator->errors()->all() as $message) {
                $problems[] = new Problem($message);
            }

            $problems = [...$problems, ...$section->problems($all($key), $all)];
        }

        return collect($problems)->unique('message')->values()->all();
    }

    /** @return list<string> */
    public function notices(array $keys): array
    {
        $all = $this->candidate($keys);

        return collect($keys)->flatMap(fn (string $key) => $this->registry->find($key)->notices($all($key), $all))->unique()->values()->all();
    }

    /** Yayındaki hâlde bulunmayan, bu taslakla ortaya çıkacak uyarılar. @return list<string> */
    public function newNotices(string $key): array
    {
        return array_values(array_diff($this->notices([$key]), $this->registry->find($key)->notices($this->settings->live($key), $this->settings->live(...))));
    }

    /** @param list<string> $keys */
    public function publish(array $keys, ?string $note = null): void
    {
        $keys = array_values(array_intersect($keys, $this->settings->drafts()));

        // Düğmeye iki kez basıldı veya taslak bu sırada silindi.
        if ($keys === []) {
            return;
        }

        if ($problems = $this->problems($keys)) {
            throw ValidationException::withMessages(['yayin' => array_column($problems, 'message')]);
        }

        DB::transaction(function () use ($keys, $note) {
            foreach ($keys as $key) {
                $section = $this->registry->find($key);
                $changes = $this->pending($key);
                $content = $this->settings->draft($key);
                $number = $this->nextNumber($key);

                $this->version($key, $number, $content, $changes, $note);
                $this->write($key, [
                    'live' => $content,
                    'draft' => null,
                    'version' => $number,
                    'meta' => $this->settings->meta($key),
                ], reload: false);
                $this->log($key, 'yayin', array_column($changes, 'label'));
            }

            $this->settings->reload();
            app(ConsentPolicy::class)->refresh();
        });

        $this->runtime->refresh();
        app(Outbox::class)->settings($keys);
    }

    /** İlk kurulum veya eski sürümden aktarma: sorgusuz ilk yayın. */
    public function install(string $key, array $content, string $note): void
    {
        $content = $this->registry->find($key)->normalized($content);

        DB::transaction(function () use ($key, $content, $note) {
            $number = $this->nextNumber($key);
            $this->version($key, $number, $content, [], $note);
            $this->write($key, ['live' => $content, 'version' => $number]);
            $this->log($key, 'kurulum');
        });
    }

    public function log(string $key, string $action, array $fields = []): void
    {
        $user = self::user();

        SettingLog::query()->create([
            'section' => $key, 'action' => $action, 'fields' => array_values($fields),
            'user_id' => $user?->id, 'user_name' => $user?->name ?? 'Sistem',
        ]);
    }

    /** @return callable(string): array */
    private function candidate(array $keys): callable
    {
        return fn (string $key) => in_array($key, $keys, true)
            ? $this->settings->draft($key) ?? $this->settings->live($key)
            : $this->settings->live($key);
    }

    private function nextNumber(string $key): int
    {
        return 1 + (int) SettingVersion::query()->where('section', $key)->max('number');
    }

    private function version(string $key, int $number, array $content, array $changes, ?string $note): void
    {
        $user = self::user();

        SettingVersion::query()->create([
            'section' => $key, 'number' => $number, 'content' => $content, 'changes' => $changes, 'note' => $note,
            'user_id' => $user?->id, 'user_name' => $user?->name ?? 'Sistem',
        ]);
    }

    private function write(string $key, array $values, bool $reload = true): void
    {
        $record = SettingSection::query()->firstOrNew(['key' => $key]);
        $record->fill($values)->save();
        $this->repository->protectMedias($this->registry->find($key), $record);

        if ($reload) {
            $this->settings->reload();
        }
    }

    private static function user(): ?User
    {
        return Auth::guard('twill_users')->user();
    }
}
