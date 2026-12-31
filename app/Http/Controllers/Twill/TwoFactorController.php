<?php

namespace App\Http\Controllers\Twill;

use A17\Twill\Models\User;
use App\Enums\PanelAction;
use App\Enums\PanelArea;
use App\Models\TwoFactorLogin;
use App\Panel\TwoFactor;
use App\Settings\Publisher;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** Kullanıcının kendi iki aşamalı girişi, giriş kodu ekranı ve yöneticinin sıfırlaması. */
class TwoFactorController
{
    private const TRIES = 5;

    private const WAIT = 900;

    public function __construct(private readonly TwoFactor $twoFactor, private readonly Publisher $publisher) {}

    public function form(Request $request): View|RedirectResponse
    {
        return $this->twoFactor->passed($request, $this->user($request)) ? redirect()->route('twill.dashboard') : view('panel.second-step');
    }

    public function check(Request $request): RedirectResponse
    {
        $user = $this->user($request);

        if (! $this->twoFactor->passed($request, $user)) {
            $this->attempt($user, fn () => $this->twoFactor->verify($user, $this->code($request)));
            $this->twoFactor->remember($request, $user);
        }

        return redirect()->intended(route('twill.dashboard'));
    }

    public function index(Request $request): Response
    {
        return $this->screen($request);
    }

    /** Parola da istenir: açık bırakılmış oturumu bulan kişi hesabı kendi telefonuna bağlayamasın. */
    public function enable(Request $request): Response
    {
        $user = $this->user($request);
        $codes = $this->attempt($user, fn () => Hash::check($request->string('parola')->value(), $user->password)
            ? $this->twoFactor->confirm($user, $this->code($request)) : null, __('Parola veya kod yanlış.'));

        $this->twoFactor->remember($request, $user);
        $this->publisher->log('giris-guvenligi', 'iki-asama-ac', [$user->name]);

        return $this->screen($request, $codes);
    }

    public function renew(Request $request): Response
    {
        $user = $this->user($request);
        $this->attempt($user, fn () => $this->twoFactor->verify($user, $this->code($request)));

        return $this->screen($request, $this->twoFactor->newCodes($user));
    }

    public function disable(Request $request): RedirectResponse
    {
        $user = $this->user($request);
        $this->attempt($user, fn () => $this->twoFactor->verify($user, $this->code($request)));
        $this->twoFactor->disable($user);
        $this->publisher->log('giris-guvenligi', 'iki-asama-kapat', [$user->name]);

        return redirect()->route('twill.iki-asama.index')->with('durum', __('İki aşamalı giriş kapatıldı.'));
    }

    /** Telefonunu ve yedek kodlarını kaybeden kullanıcı için. Yetkisi AuthorizePanel içindedir. */
    public function reset(Request $request, int $user): RedirectResponse
    {
        $target = User::query()->findOrFail($user);
        abort_if($target->isSuperAdmin() && ! $this->user($request)->isSuperAdmin(), 403);
        // Kendi korumasını kodla kapatır.
        abort_if($target->is($this->user($request)), 403);

        $this->twoFactor->disable($target);
        $this->publisher->log('giris-guvenligi', 'iki-asama-sifirla', [$target->name]);

        return redirect()->route('twill.iki-asama.index')->with('durum', __(':name için iki aşamalı giriş sıfırlandı. Bir sonraki girişte kod sorulmaz.', ['name' => $target->name]));
    }

    /** @param list<string>|null $codes yalnızca bu yanıtta görünen yedek kodlar */
    private function screen(Request $request, ?array $codes = null): Response
    {
        $user = $this->user($request);
        $enabled = $this->twoFactor->enabled($user);
        $pending = $enabled ? null : $this->twoFactor->begin($user);

        return response(view('panel.two-factor', [
            'enabled' => $enabled,
            'required' => $this->twoFactor->required($user),
            'codes' => $codes,
            'left' => $this->twoFactor->codesLeft($user),
            'qr' => $pending ? $this->twoFactor->qr($user, $pending) : null,
            'secret' => $pending ? $this->twoFactor->readable($pending) : null,
            'user' => $user,
            'users' => $user->can('panel', [PanelArea::Administration, PanelAction::Edit]) ? User::query()->where('published', true)->orderBy('name')->get() : null,
            'confirmed' => TwoFactorLogin::query()->whereNotNull('confirmed_at')->pluck('confirmed_at', 'user_id'),
        ]))->header('Cache-Control', 'no-store');
    }

    /** Altı haneli kod denenerek bulunamasın; sayaç kullanıcıya bağlıdır, adres değiştirmek sıfırlamaz. */
    private function attempt(User $user, Closure $check, ?string $message = null): mixed
    {
        $key = 'iki-asama|'.$user->id;

        if (RateLimiter::tooManyAttempts($key, self::TRIES)) {
            throw ValidationException::withMessages(['kod' => __('Çok fazla deneme yapıldı. :minutes dakika sonra yeniden deneyin.', ['minutes' => (int) ceil(RateLimiter::availableIn($key) / 60)])]);
        }

        // Eşzamanlı istekler sınırı aşamasın diye deneme, sonucundan önce sayılır.
        RateLimiter::hit($key, self::WAIT);
        $result = $check();

        if (! $result) {
            throw ValidationException::withMessages(['kod' => $message ?? __('Kod yanlış veya daha önce kullanılmış. Uygulamadaki yeni kodu yazın.')]);
        }

        RateLimiter::clear($key);

        return $result;
    }

    private function code(Request $request): string
    {
        return mb_substr($request->string('kod')->value(), 0, 40);
    }

    /** Başka kullanıcının yerine geçen yönetici onun korumasına dokunamaz. */
    private function user(Request $request): User
    {
        abort_if($request->session()->has('impersonate'), 403);

        return $request->user('twill_users');
    }
}
