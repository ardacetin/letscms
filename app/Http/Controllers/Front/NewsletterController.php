<?php

namespace App\Http\Controllers\Front;

use App\Newsletter\Newsletter;
use App\Newsletter\NewsletterException;
use App\Site\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/** Alt bilgideki ve sayfalardaki bülten alanı. Adres sitede saklanmaz, doğrudan servise gider. */
class NewsletterController
{
    public function __invoke(Request $request, Newsletter $newsletter, Site $site): RedirectResponse
    {
        abort_unless($newsletter->enabled(), 404);

        if (in_array($request->input('locale'), $site->locales(), true)) {
            app()->setLocale($request->input('locale'));
        }

        // Görünmeyen alanı yalnızca otomatik doldurucular yazar.
        if ($request->filled('web_sitesi')) {
            return $this->back($request, 'failed');
        }

        if (Validator::make($request->only('email'), ['email' => ['required', 'string', 'email', 'max:190']])->fails()) {
            return $this->back($request, 'invalid');
        }

        try {
            $newsletter->subscribe($request->input('email'));
        } catch (NewsletterException $exception) {
            Log::error('Bülten kaydı yapılamadı.', ['service' => $exception->service, 'status' => $exception->status]);

            return $this->back($request, 'failed');
        }

        return $this->back($request, 'sent');
    }

    private function back(Request $request, string $status): RedirectResponse
    {
        $place = is_string($request->input('yer')) && preg_match('/^bulten-[a-z0-9-]{1,40}$/', $request->input('yer')) ? $request->input('yer') : 'bulten-alt';

        $response = redirect()->back()->withFragment($place)->with('newsletter_status', [$place => $status]);

        return $status !== 'sent' && is_string($request->input('email')) ? $response->withInput($request->only('email')) : $response;
    }
}
