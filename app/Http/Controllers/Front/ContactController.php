<?php

namespace App\Http\Controllers\Front;

use App\Http\Requests\Front\ContactRequest;
use App\Mail\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ContactController
{
    public function __invoke(ContactRequest $request): RedirectResponse
    {
        $recipient = config('site.contact.recipient');

        if (blank($recipient)) {
            Log::error('İletişim formu gönderilemedi: CONTACT_RECIPIENT tanımlı değil.');

            return $this->failed();
        }

        try {
            Mail::to($recipient)->send(new ContactMessage(...$request->safe()->only(['name', 'email', 'message'])));
        } catch (Throwable $exception) {
            // Mesajın kendisi ve gönderen bilgisi bilinçli olarak loglanmaz.
            Log::error('İletişim formu e-postası gönderilemedi.', ['exception' => $exception::class]);

            return $this->failed();
        }

        return $this->back()->with('contact_status', 'sent');
    }

    private function failed(): RedirectResponse
    {
        return $this->back()->withInput()->with('contact_status', 'failed');
    }

    private function back(): RedirectResponse
    {
        return redirect()->back()->withFragment('iletisim-formu');
    }
}
