<?php

namespace App\Webhook;

use App\Models\Article;
use App\Models\Entry;
use App\Models\Form;
use App\Models\Page;
use App\Models\WebhookDelivery;
use App\Settings\Sections\Webhooks;
use App\Settings\Settings;
use App\Site\Site;
use App\Support\SiteUrls;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * İstek boyunca olanları toplar, yanıt gönderildikten sonra bildirir. Başarısız istekte
 * hiçbir şey bildirilmez. İçeriğin önceki ve sonraki hâli karşılaştırılır; bu yüzden bir
 * kayıt işlemi modeli kaç kez yazarsa yazsın tek bildirim çıkar.
 */
class Outbox
{
    private const NEXT = 'webhook-siradaki';

    /** Teslim edilemeyen bildirimin yeniden denenme aralıkları (dakika). */
    private const RETRIES = [1, 5, 30, 120, 720];

    private const KEEP_DAYS = 30;

    /** @var array<string, array{Page|Article|Entry, bool}> kayıt => model ve istekten önceki yayın durumu */
    private array $contents = [];

    /** @var list<array{Event, array}> */
    private array $events = [];

    private bool $muted = false;

    public function __construct(private readonly Settings $settings, private readonly Sender $sender) {}

    public function content(Page|Article|Entry $item): void
    {
        if ($this->listens()) {
            $this->contents[$item->getTable().':'.$item->getKey()] ??= [$item, (bool) $item->getRawOriginal('published') && $item->getRawOriginal('deleted_at') === null];
            $this->later();
        }
    }

    /** Toplu aktarımda her kayıt için ayrı bildirim gönderilmez. */
    public function quietly(Closure $work): mixed
    {
        $before = $this->muted;
        $this->muted = true;

        try {
            return $work();
        } finally {
            $this->muted = $before;
        }
    }

    public function form(Form $form): void
    {
        $this->push(Event::FormSubmitted, ['form_id' => $form->id, 'form' => $form->title, 'locale' => app()->getLocale()]);
    }

    /** @param list<string> $sections */
    public function settings(array $sections): void
    {
        $this->push(Event::SettingsPublished, ['sections' => $sections]);
    }

    /** Panelden istenen deneme; hemen gönderilir. */
    public function test(int $slot): WebhookDelivery
    {
        return $this->attempt($this->store(Event::Test, ['message' => 'Bu bir denemedir.'], $slot));
    }

    public function retry(WebhookDelivery $delivery): WebhookDelivery
    {
        $this->attempt($delivery);
        $this->schedule();

        return $delivery;
    }

    /** Yanıttan sonra çalışır. */
    public function flush(): void
    {
        foreach ($this->contents as [$item, $before]) {
            $now = $item::query()->with(['translations', ...$item::ADDRESS])->find($item->getKey());
            $after = (bool) $now?->published;
            $event = match (true) {
                $before && $now === null => Event::Deleted,
                $before && ! $after => Event::Unpublished,
                ! $before && $after => Event::Published,
                $before && $after => Event::Updated,
                default => null,
            };
            $event === null || $this->events[] = [$event, $this->describe($now ?? $item)];
        }

        $events = $this->events;
        $this->contents = $this->events = [];

        foreach ($events as [$event, $data]) {
            foreach ($this->slots($event) as $slot) {
                $this->store($event, $data, $slot);
            }
        }

        $this->sendDue();
    }

    /** Cron olmadığı için gecikmiş denemeleri siteye gelen istekler başlatır. */
    public function sendDueIfAny(): void
    {
        $next = Cache::get(self::NEXT);

        if ($next !== null && $next <= now()->getTimestamp()) {
            $this->sendDue();
        }
    }

    public function sendDue(): void
    {
        WebhookDelivery::query()->where('created_at', '<', now()->subDays(self::KEEP_DAYS))->delete();

        foreach (WebhookDelivery::query()->where('status', 'bekliyor')->where('next_attempt_at', '<=', now())->orderBy('id')->limit(6)->get() as $delivery) {
            // İki istek aynı bildirimi birlikte göndermesin.
            $mine = WebhookDelivery::query()->whereKey($delivery->id)->where('status', 'bekliyor')->where('next_attempt_at', '<=', now())
                ->update(['next_attempt_at' => now()->addMinutes(2)]);
            $mine && $this->attempt($delivery);
        }

        $this->schedule();
    }

    /** Sıradaki denemenin zamanı; her istekte tabloya bakılmasın diye önbellekte durur. */
    private function schedule(): void
    {
        $next = WebhookDelivery::query()->where('status', 'bekliyor')->min('next_attempt_at');
        $next === null ? Cache::forget(self::NEXT) : Cache::forever(self::NEXT, Carbon::parse($next)->getTimestamp());
    }

    private function push(Event $event, array $data): void
    {
        if ($this->listens()) {
            $this->events[] = [$event, $data];
            $this->later();
        }
    }

    private function later(): void
    {
        defer(fn () => $this->flush(), self::class);
    }

    private function listens(): bool
    {
        if ($this->muted) {
            return false;
        }

        $content = $this->settings->live('webhook');

        return collect(range(1, Webhooks::SLOTS))->contains(fn (int $slot) => Webhooks::ready($content, $slot));
    }

    /** @return list<int> */
    private function slots(Event $event): array
    {
        $content = $this->settings->live('webhook');

        return array_values(array_filter(range(1, Webhooks::SLOTS), fn (int $slot) => Webhooks::ready($content, $slot) && in_array($event->value, $content["events_$slot"], true)));
    }

    private function store(Event $event, array $data, int $slot): WebhookDelivery
    {
        return WebhookDelivery::query()->create([
            'message_id' => (string) Str::uuid(), 'slot' => $slot, 'event' => $event->value,
            'host' => (string) parse_url((string) $this->settings->live('webhook')["url_$slot"], PHP_URL_HOST),
            'payload' => ['type' => $event->value, 'timestamp' => now()->toIso8601String(), 'data' => $data],
            'status' => 'bekliyor', 'next_attempt_at' => now(),
        ]);
    }

    private function attempt(WebhookDelivery $delivery): WebhookDelivery
    {
        $content = $this->settings->live('webhook');
        $slot = $delivery->slot;

        if (! Sender::sendsReal()) {
            $delivery->update(['status' => 'yerel', 'next_attempt_at' => null]);

            return $delivery;
        }

        if (! Webhooks::ready($content, $slot)) {
            $delivery->update(['status' => 'olmadi', 'error' => 'Adres kapalı veya bilgileri eksik.', 'next_attempt_at' => null]);

            return $delivery;
        }

        try {
            [$status, $error] = $this->sender->send($content["url_$slot"], $content["secret_$slot"], $delivery->message_id, $delivery->payload);
        } catch (Throwable $exception) {
            // Beklenmeyen hata da bir denemedir; bildirim sonsuza dek beklemesin, sıradakiler takılmasın.
            Log::error('Bildirim gönderilemedi.', ['delivery' => $delivery->id, 'exception' => $exception::class]);
            [$status, $error] = [null, 'Bildirim hazırlanırken hata oluştu.'];
        }

        $done = $error === null;
        $wait = $delivery->event === Event::Test->value ? null : (self::RETRIES[$delivery->attempts] ?? null);
        $delivery->update([
            'host' => (string) parse_url($content["url_$slot"], PHP_URL_HOST), 'attempts' => $delivery->attempts + 1,
            'status' => $done ? 'gitti' : ($wait === null ? 'olmadi' : 'bekliyor'),
            'response_status' => $status, 'error' => $error, 'next_attempt_at' => $done || $wait === null ? null : now()->addMinutes($wait),
        ]);

        return $delivery;
    }

    private function describe(Page|Article|Entry $item): array
    {
        $urls = app(SiteUrls::class);

        return [
            'id' => $item->id,
            'type' => $item->getTable(),
            ...($item instanceof Entry ? ['content_type' => $item->type?->title] : []),
            'title' => $item->translations->pluck('title', 'locale')->filter()->all(),
            'urls' => collect(app(Site::class)->locales())->mapWithKeys(fn (string $locale) => [$locale => $urls->for($item, $locale)])->filter()->map($urls->absolute(...))->all(),
            'publish_at' => ! $item instanceof Page ? $item->publish_start_date?->toIso8601String() : null,
        ];
    }
}
