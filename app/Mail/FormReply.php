<?php

namespace App\Mail;

use App\Models\Form;
use App\Settings\Settings;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Ziyaretçiye giden otomatik yanıt, onun dilinde. Yazdıkları iletiye konmaz: başkasının adresini yazan
 * biri formu kendi metnini yollamak için kullanamaz.
 */
class FormReply extends Mailable
{
    public function __construct(public readonly Form $form) {}

    public function envelope(): Envelope
    {
        $recipients = $this->form->recipientList();

        return new Envelope(
            replyTo: $recipients === [] ? [] : [new Address($recipients[0])],
            subject: app(Settings::class)->get('genel.name').': '.$this->form->text('reply_subject'),
        );
    }

    public function content(): Content
    {
        return new Content(text: 'mail.reply', with: [
            'text' => $this->form->text('reply_text'),
            'footer' => app(Settings::class)->text('eposta.footer', app()->getLocale()),
        ]);
    }
}
