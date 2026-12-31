<?php

namespace App\Panel;

use A17\Twill\Models\User;
use App\Enums\PanelAction;
use App\Enums\PanelArea;
use App\Models\TwoFactorLogin;
use App\Settings\Settings;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PragmaRX\Google2FA\Google2FA;

/**
 * İki aşamalı giriş: paroladan sonra telefondaki uygulamanın ürettiği altı haneli kod.
 * Twill'in hazır özelliği kullanılmaz: kod denemesini sınırlamaz, parola sıfırlamada kod
 * sormaz ve profil isteğiyle kodsuz kapatılabilir. Burada denetim oturumdadır; oturum hangi
 * yoldan açılırsa açılsın RequireSecondStep kodu ister.
 */
class TwoFactor
{
    private const SESSION = 'iki-asama';

    private const CODES = 8;

    public function __construct(private readonly Google2FA $engine, private readonly Settings $settings, private readonly PanelAccess $access) {}

    public function enabled(User $user): bool
    {
        return $this->record($user)?->confirmed_at !== null;
    }

    /** Taslaktaki kural yayımlanana kadar kimseyi etkilemez. */
    public function required(User $user): bool
    {
        return match ($this->settings->live('giris-guvenligi')['two_factor']) {
            'herkes' => true,
            'yoneticiler' => $this->access->allows($user, PanelArea::Administration, PanelAction::Edit),
            default => false,
        };
    }

    /** Bu oturumda kod girildi mi? Koruma yeniden kurulursa eski oturumlar da yeniden sorar. */
    public function passed(Request $request, User $user): bool
    {
        $record = $this->record($user);

        return $record?->confirmed_at === null || $request->session()->get(self::SESSION) === $this->mark($record);
    }

    public function remember(Request $request, User $user): void
    {
        $request->session()->regenerate();
        $request->session()->put(self::SESSION, $this->mark($this->record($user)));
    }

    /** Tamamlanmamış kurulum; anahtar, kod doğrulanana kadar aynı kalır. */
    public function begin(User $user): TwoFactorLogin
    {
        $record = TwoFactorLogin::query()->firstOrCreate(['user_id' => $user->id], ['secret' => $this->engine->generateSecretKey(32)]);

        // Uygulama anahtarı değiştiyse yarım kalmış kurulum okunamaz; yeniden başlar.
        if ($record->confirmed_at === null && $this->secret($record) === null) {
            $record->update(['secret' => $this->engine->generateSecretKey(32)]);
        }

        return $record;
    }

    /** @return list<string>|null yedek kodlar; kod yanlışsa null */
    public function confirm(User $user, string $code): ?array
    {
        return $this->locked($user, function (TwoFactorLogin $record) use ($code) {
            if ($record->confirmed_at !== null || ! $this->acceptTimed($record, $code)) {
                return null;
            }

            $record->confirmed_at = now();

            return $this->renewCodes($record);
        });
    }

    /** Uygulamanın ürettiği kod veya bir kez kullanılabilen yedek kod. */
    public function verify(User $user, string $code): bool
    {
        return (bool) $this->locked($user, function (TwoFactorLogin $record) use ($code) {
            if ($record->confirmed_at === null) {
                return false;
            }

            if ($this->acceptTimed($record, $code)) {
                return $record->save();
            }

            $left = array_values(array_filter($record->recovery_codes ?? [], fn (string $hash) => ! hash_equals($hash, $this->hash($code))));

            return count($left) < count($record->recovery_codes ?? []) && $record->update(['recovery_codes' => $left]);
        });
    }

    /** @return list<string> */
    public function newCodes(User $user): array
    {
        return $this->locked($user, fn (TwoFactorLogin $record) => $this->renewCodes($record)) ?? [];
    }

    public function codesLeft(User $user): int
    {
        return count($this->record($user)?->recovery_codes ?? []);
    }

    public function disable(User $user): void
    {
        TwoFactorLogin::query()->where('user_id', $user->id)->delete();
    }

    /** Uygulamaya elle yazılabilen anahtar, dörtlü gruplar hâlinde. */
    public function readable(TwoFactorLogin $record): string
    {
        return implode(' ', str_split((string) $this->secret($record), 4));
    }

    public function qr(User $user, TwoFactorLogin $record): string
    {
        $address = $this->engine->getQRCodeUrl((string) $this->settings->live('genel')['name'], $user->email, (string) $this->secret($record));
        $svg = (new Writer(new ImageRenderer(new RendererStyle(220, 2), new SvgImageBackEnd)))->writeString($address);

        return substr($svg, (int) strpos($svg, '<svg'));
    }

    private function record(User $user): ?TwoFactorLogin
    {
        return TwoFactorLogin::query()->firstWhere('user_id', $user->id);
    }

    /** Aynı kodla gelen iki istekten yalnızca biri geçsin diye kayıt kilitlenir. */
    private function locked(User $user, callable $work): mixed
    {
        return DB::transaction(function () use ($user, $work) {
            $record = TwoFactorLogin::query()->where('user_id', $user->id)->lockForUpdate()->first();

            return $record === null ? null : $work($record);
        });
    }

    private function acceptTimed(TwoFactorLogin $record, string $code): bool
    {
        $code = (string) preg_replace('/\s+/', '', $code);
        $secret = $this->secret($record);

        if ($secret === null || ! preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        // Kütüphane saati time() ile okur; testler ve sunucu aynı saati kullansın.
        $step = $this->engine->verifyKeyNewer($secret, $code, $record->last_step, 1, intdiv(now()->getTimestamp(), 30));

        if ($step === false) {
            return false;
        }

        $record->last_step = (int) $step;

        return true;
    }

    /** @return list<string> */
    private function renewCodes(TwoFactorLogin $record): array
    {
        $codes = array_map(fn () => implode('-', str_split(strtolower($this->engine->generateSecretKey(16)), 4)), range(1, self::CODES));
        $record->recovery_codes = array_map($this->hash(...), $codes);
        $record->save();

        return $codes;
    }

    private function hash(string $code): string
    {
        return hash_hmac('sha256', (string) preg_replace('/[^a-z2-7]/', '', strtolower($code)), (string) config('app.key'));
    }

    private function mark(TwoFactorLogin $record): string
    {
        return $record->id.'|'.$record->confirmed_at?->getTimestamp();
    }

    private function secret(TwoFactorLogin $record): ?string
    {
        try {
            return $record->secret;
        } catch (DecryptException) {
            return null;
        }
    }
}
