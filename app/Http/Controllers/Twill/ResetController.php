<?php

namespace App\Http\Controllers\Twill;

use App\Backup\BackupFailed;
use App\Backup\Contents;
use App\Backup\SiteReset;
use App\Settings\Publisher;
use App\Settings\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** Siteyi sıfırlama. Üç onay ayrı isteklerdir ve sırası sunucuda tutulur; adım atlanamaz. */
class ResetController
{
    private const STEP = 'sifirlama';

    /** Onaylar arasında en çok bu kadar saniye geçebilir. */
    private const PATIENCE = 600;

    public function __construct(private readonly Settings $settings) {}

    public function show(Request $request): View
    {
        return view('panel.reset', [
            'step' => $this->step($request) + 1,
            'name' => $this->name(),
            'counts' => [
                __('Sayfalar') => DB::table('pages')->count(),
                __('Haberler ve duyurular') => DB::table('articles')->count(),
                __('Diğer içerik kayıtları') => DB::table('entries')->count(),
                __('Formlar') => DB::table('forms')->count(),
                __('Form yanıtları') => DB::table('form_entries')->count(),
                __('Görseller') => DB::table('twill_medias')->count(),
                __('Belgeler') => DB::table('twill_files')->count(),
                __('Yönlendirmeler') => DB::table('redirects')->count(),
            ],
            'mediaSize' => $this->step($request) === 2 ? Contents::mediaSize() : 0,
        ]);
    }

    /** Birinci ve ikinci "evet". */
    public function agree(Request $request): RedirectResponse
    {
        $step = $this->step($request);

        if ($step < 2 && $request->integer('adim') === $step + 1) {
            $request->session()->put(self::STEP, ['adim' => $step + 1, 'an' => now()->getTimestamp()]);
        }

        return redirect()->route('twill.sifirla.show');
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget(self::STEP);

        return redirect()->route('twill.yedekler.index')->with('durum', __('Vazgeçtiniz. Site değişmedi.'));
    }

    /** Üçüncü "evet": site adı ve parola. */
    public function run(Request $request, SiteReset $reset, Publisher $publisher): RedirectResponse
    {
        if ($this->step($request) !== 2) {
            $request->session()->forget(self::STEP);

            return redirect()->route('twill.sifirla.show')->withErrors(['adim' => __('Onayların süresi doldu. Baştan başlayın.')]);
        }

        $user = $request->user('twill_users');
        abort_if($request->session()->has('impersonate'), 403);
        $key = 'sifirlama|'.$user->id;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['parola' => __('Çok fazla deneme yapıldı. :minutes dakika sonra yeniden deneyin.', ['minutes' => (int) ceil(RateLimiter::availableIn($key) / 60)])]);
        }

        RateLimiter::hit($key, 900);

        if (trim($request->string('ad')->value()) !== $this->name()) {
            throw ValidationException::withMessages(['ad' => __('Site adı aynı değil. Ekranda gördüğünüz gibi yazın.')]);
        }

        if (! Hash::check($request->string('parola')->value(), $user->password)) {
            throw ValidationException::withMessages(['parola' => __('Parola yanlış.')]);
        }

        try {
            $backup = $reset->run($request->boolean('medya'));
        } catch (BackupFailed $problem) {
            throw ValidationException::withMessages(['yedek' => $problem->getMessage()]);
        }

        RateLimiter::clear($key);
        $request->session()->forget(self::STEP);
        $publisher->log('yedekleme', 'sifirla', [$backup]);

        return redirect()->route('twill.yedekler.index')->with('durum', __('Site sıfırlandı. Önceki hâli listede "Site sıfırlanmadan önce" yedeği olarak duruyor.'));
    }

    /** @return int verilmiş onay sayısı */
    private function step(Request $request): int
    {
        $state = $request->session()->get(self::STEP);

        return is_array($state) && $state['an'] > now()->getTimestamp() - self::PATIENCE ? $state['adim'] : 0;
    }

    private function name(): string
    {
        return trim((string) $this->settings->live('genel')['name']) ?: config('site.key');
    }
}
