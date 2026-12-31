<?php

namespace App\Http\Controllers\Twill;

use App\Models\WebhookDelivery;
use App\Settings\Sections\Webhooks;
use App\Settings\Settings;
use App\Webhook\Event;
use App\Webhook\Outbox;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/** Giden bildirimler, deneme ve yeniden gönderme. */
class WebhookController
{
    public function __construct(private readonly Settings $settings, private readonly Outbox $outbox) {}

    public function index(): View
    {
        $content = $this->settings->live('webhook');

        return view('panel.webhooks', [
            'slots' => collect(range(1, Webhooks::SLOTS))->filter(fn (int $slot) => $content["enabled_$slot"])
                ->mapWithKeys(fn (int $slot) => [$slot => $content["name_$slot"] ?: "$slot. adres"])->all(),
            'deliveries' => WebhookDelivery::query()->latest('id')->paginate(40),
            'events' => collect(Event::cases())->mapWithKeys(fn (Event $event) => [$event->value => $event->label()])->all(),
        ]);
    }

    public function test(int $slot): RedirectResponse
    {
        abort_unless($slot >= 1 && $slot <= Webhooks::SLOTS && $this->settings->live('webhook')["enabled_$slot"], 404);

        return $this->result($this->outbox->test($slot));
    }

    public function retry(int $delivery): RedirectResponse
    {
        return $this->result($this->outbox->retry(WebhookDelivery::query()->where('status', '!=', 'gitti')->findOrFail($delivery)));
    }

    private function result(WebhookDelivery $delivery): RedirectResponse
    {
        $back = redirect()->route('twill.bildirimler.index');

        return match ($delivery->status) {
            'gitti' => $back->with('durum', __('Bildirim :host adresine teslim edildi.', ['host' => $delivery->host])),
            'yerel' => $back->with('durum', __('Bu kurulum canlı değil; bildirim hazırlandı ama gönderilmedi.')),
            default => $back->withErrors(['bildirim' => implode(' ', array_filter([
                __('Bildirim teslim edilemedi.'), __($delivery->error),
                $delivery->response_status ? __('Yanıt kodu: :status.', ['status' => $delivery->response_status]) : '',
            ]))]),
        };
    }
}
