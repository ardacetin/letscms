<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use App\Panel\PanelLanguage;
use App\Settings\Settings;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bearer anahtarını denetler ve isteği anahtarın sahibi adına çalıştırır; böylece
 * sürümler ve geçmiş doğru kişiye yazılır. Oturum açmaz, çerez bırakmaz.
 */
class AuthenticateApi
{
    private const WRONG_KEYS = 20;

    public function __construct(private readonly Settings $settings) {}

    public function handle(Request $request, Closure $next, string $channel): Response
    {
        $settings = $this->settings->live('api');
        abort_unless($settings[$channel.'_enabled'], 404);
        PanelLanguage::use($request->getPreferredLanguage(array_unique([config('twill.locale'), ...array_keys(PanelLanguage::NAMES)])));

        if (app()->isProduction() && ! $request->isSecure()) {
            return $this->refuse(403, __('Yalnızca https:// ile bağlanın.'));
        }

        $guesses = 'api-yanlis|'.sha1($request->ip().config('app.key'));

        if (RateLimiter::tooManyAttempts($guesses, self::WRONG_KEYS)) {
            return $this->refuse(429, __('Çok fazla geçersiz anahtar denendi.'), ['Retry-After' => (string) RateLimiter::availableIn($guesses)]);
        }

        if (! $key = ApiKey::findValid($request->bearerToken())) {
            RateLimiter::hit($guesses, 600);

            return $this->refuse(401, __('Anahtar yok, geçersiz, iptal edilmiş veya süresi dolmuş.'), ['WWW-Authenticate' => 'Bearer']);
        }

        $counter = 'api|'.$key->id;

        if (RateLimiter::tooManyAttempts($counter, $settings['rate'])) {
            return $this->refuse(429, __('Bu anahtarın dakikalık istek sınırı doldu.'), ['Retry-After' => (string) RateLimiter::availableIn($counter)]);
        }

        RateLimiter::hit($counter);
        $key->touchUsage();
        Auth::guard('twill_users')->setUser($key->owner);
        $request->attributes->set('api-key', $key);

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }

    private function refuse(int $status, string $message, array $headers = []): JsonResponse
    {
        return response()->json(['message' => $message], $status, $headers + ['Cache-Control' => 'no-store']);
    }
}
