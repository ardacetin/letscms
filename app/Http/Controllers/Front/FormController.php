<?php

namespace App\Http\Controllers\Front;

use App\Enums\FormFieldType;
use App\Forms\Entries;
use App\Http\Requests\Front\SubmitFormRequest;
use App\Mail\FormMessage;
use App\Mail\FormReply;
use App\Models\Form;
use App\Newsletter\Newsletter;
use App\Newsletter\NewsletterException;
use App\Webhook\Outbox;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class FormController
{
    public function __invoke(SubmitFormRequest $request, Form $form, Newsletter $newsletter, Outbox $outbox, Entries $entries): RedirectResponse
    {
        // Kapalı form, yazılanların yerine kapanış metnini gösterir.
        if (! $form->isOpen()) {
            return $this->back($form, 'closed');
        }

        if ($request->looksAutomatic()) {
            return $this->failed($request, $form);
        }

        $recipients = $form->recipientList();

        if ($recipients === []) {
            Log::error('Form gönderilemedi: panelde alıcı tanımlı değil.', ['form' => $form->id]);

            return $this->failed($request, $form);
        }

        if (! $form->reserveSubmission()) {
            return $this->back($form, 'closed');
        }

        $answers = $request->answers();
        $entry = $entries->store($form, $answers, $request->files());

        try {
            Mail::to($recipients)->send(new FormMessage($form, $answers, $request->files()));
            $entry?->update(['mailed' => true]);
        } catch (Throwable $exception) {
            // Yazılanlar ve gönderen bilgisi bilinçli olarak loglanmaz.
            Log::error('Form e-postası gönderilemedi.', ['form' => $form->id, 'exception' => $exception::class]);

            // Panelde duran yanıt kaybolmadı; ziyaretçi aynı şeyi yeniden göndermesin. Özet ekranı yöneticiyi uyarır.
            if ($entry === null) {
                $form->releaseSubmission();

                return $this->failed($request, $form);
            }
        }

        // Yanıt kuruma ulaştı; bundan sonraki aksaklık ziyaretçiye "gönderilemedi" dedirtmez.
        $outbox->form($form);

        $first = fn (FormFieldType $type) => collect($answers)->firstWhere('type', $type)['value'] ?? '';
        $email = $first(FormFieldType::Email);

        if ($email !== '') {
            $this->reply($form, $email);

            if ($request->wantsNewsletter()) {
                $this->subscribe($newsletter, $form, $email, $first(FormFieldType::Name));
            }
        }

        $next = $form->successUrl();

        return $next === null ? $this->back($form, 'sent') : redirect()->to($next);
    }

    private function reply(Form $form, string $email): void
    {
        if (! $form->option('reply_enabled')) {
            return;
        }

        try {
            Mail::to($email)->send(new FormReply($form));
        } catch (Throwable $exception) {
            Log::error('Otomatik yanıt gönderilemedi.', ['form' => $form->id, 'exception' => $exception::class]);
        }
    }

    private function subscribe(Newsletter $newsletter, Form $form, string $email, string $person): void
    {
        try {
            $newsletter->subscribe($email, $person);
        } catch (NewsletterException $exception) {
            Log::error('Formdan bülten kaydı yapılamadı.', ['form' => $form->id, 'service' => $exception->service, 'status' => $exception->status]);
        }
    }

    private function failed(SubmitFormRequest $request, Form $form): RedirectResponse
    {
        return $this->back($form, 'failed')->withInput($request->except(['form_sure', 'web_sitesi']));
    }

    private function back(Form $form, string $status): RedirectResponse
    {
        return redirect()->back()->withFragment('form-'.$form->id)->with('form_status', [$form->id => $status]);
    }
}
