<?php

namespace App\Models;

use A17\Twill\Models\User;
use App\Api\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** Panelden açılan API ve MCP anahtarı. Metni yalnızca oluşturulurken bir kez görülür. */
class ApiKey extends Model
{
    private const PREFIX = 'site_';

    protected $fillable = ['name', 'hash', 'hint', 'scopes', 'user_id', 'expires_at', 'last_used_at', 'revoked_at'];

    protected $hidden = ['hash'];

    protected $casts = ['scopes' => 'array', 'expires_at' => 'datetime', 'last_used_at' => 'datetime', 'revoked_at' => 'datetime'];

    /** @return array{self, string} kayıt ve bir daha gösterilmeyecek anahtar */
    public static function issue(User $owner, string $name, array $scopes, ?int $days): array
    {
        $plain = self::PREFIX.Str::random(48);

        return [self::query()->create([
            'name' => $name, 'scopes' => array_values($scopes), 'user_id' => $owner->id,
            'hash' => hash('sha256', $plain), 'hint' => substr($plain, 0, 9),
            'expires_at' => $days === null ? null : now()->addDays($days),
        ]), $plain];
    }

    /** Geçerli anahtar; sahibi kapatılmış veya silinmişse anahtar da çalışmaz. */
    public static function findValid(?string $plain): ?self
    {
        if (! is_string($plain) || ! str_starts_with($plain, self::PREFIX)) {
            return null;
        }

        $key = self::query()->usable()->where('hash', hash('sha256', $plain))->with('owner')->first();

        return $key?->owner?->isPublished() ? $key : null;
    }

    public function scopeUsable(Builder $query): void
    {
        $query->whereNull('revoked_at')->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function has(Scope $scope): bool
    {
        return in_array($scope->value, $this->scopes, true);
    }

    /** Her istekte yazmamak için dakikada bir güncellenir. */
    public function touchUsage(): void
    {
        if ($this->last_used_at === null || $this->last_used_at->lt(now()->subMinute())) {
            $this->newQuery()->whereKey($this->id)->toBase()->update(['last_used_at' => now()]);
        }
    }
}
