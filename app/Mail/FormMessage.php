<?php

namespace App\Mail;

use App\Enums\FormFieldType;
use App\Models\Form;
use App\Settings\Settings;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Form gönderimi. Metinler kurumun dilindedir; ziyaretçi başka dilde yazdıysa ayrıca belirtilir. */
class FormMessage extends Mailable
{
    /** @param list<array{type: FormFieldType, label: string, value: string}> $answers */
    public function __construct(public readonly Form $form, public readonly array $answers) {}

    public function envelope(): Envelope
    {
        $email = $this->first(FormFieldType::Email);
        $name = $this->first(FormFieldType::Name);
        $subject = trim((string) ($this->form->texts['subject'][config('site.default_locale')] ?? '')) ?: $this->form->title;

        return new Envelope(
            replyTo: $email === '' ? [] : [new Address($email, $name)],
            subject: app(Settings::class)->get('genel.name').': '.$subject.($name === '' ? '' : ' ('.$name.')'),
        );
    }

    public function content(): Content
    {
        $settings = app(Settings::class);
        $default = config('site.default_locale');
        $visitor = app()->getLocale();

        return new Content(text: 'mail.form', with: [
            'intro' => str_replace('{form}', $this->form->title, $settings->text('eposta.intro', $default)),
            'language' => $visitor === $default ? null : __('site.mail.language', [], $default).': '.trans('site.language_name', [], $visitor),
            'footer' => $settings->text('eposta.footer', $default),
        ]);
    }

    private function first(FormFieldType $type): string
    {
        return collect($this->answers)->firstWhere('type', $type)['value'] ?? '';
    }
}
