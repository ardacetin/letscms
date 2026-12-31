<?php

namespace App\Http\Controllers\Front;

use App\Http\Requests\Front\SubmitFormRequest;
use App\Mail\FormMessage;
use App\Models\Form;
use App\Settings\MailTransport;
use App\Webhook\Outbox;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class FormController
{
    public function __invoke(SubmitFormRequest $request, Form $form, MailTransport $transport, Outbox $outbox): RedirectResponse
    {
        $recipients = $form->recipientList();

        if ($recipients === []) {
            Log::error('Form gönderilemedi: panelde alıcı tanımlı değil.', ['form' => $form->id]);

            return $this->back($form, 'failed')->withInput();
        }

        try {
            $transport->mailer()->to($recipients)->send(new FormMessage($form, $request->answers()));
        } catch (Throwable $exception) {
            // Yazılanlar ve gönderen bilgisi bilinçli olarak loglanmaz.
            Log::error('Form e-postası gönderilemedi.', ['form' => $form->id, 'exception' => $exception::class]);

            return $this->back($form, 'failed')->withInput();
        }

        $outbox->form($form);

        return $this->back($form, 'sent');
    }

    private function back(Form $form, string $status): RedirectResponse
    {
        return redirect()->back()->withFragment('form-'.$form->id)->with('form_status', [$form->id => $status]);
    }
}
