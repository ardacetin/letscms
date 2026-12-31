<?php

namespace App\Mail;

use App\Models\SiteSetting;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ContactMessage extends Mailable
{
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly string $message,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->email, $this->name)],
            subject: SiteSetting::current()->name.' iletişim formu: '.$this->name,
        );
    }

    public function content(): Content
    {
        // "message" adı Laravel'in e-posta görünümlerinde ayrılmıştır.
        return new Content(text: 'mail.contact', with: [
            'senderName' => $this->name,
            'senderEmail' => $this->email,
            'body' => $this->message,
        ]);
    }
}
