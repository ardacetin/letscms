<?php

namespace App\Support;

use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Sitenin panelden seçilen saat dilimi. Kayıtlar kurulumun sabit saat diliminde
 * (config app.timezone) durur; yalnızca ziyaretçiye ve panele gösterilen saat değişir.
 */
class SiteTime
{
    public static function zone(): string
    {
        return config('site.timezone') ?: config('app.timezone');
    }

    public static function now(): CarbonInterface
    {
        return Carbon::now()->setTimezone(self::zone());
    }

    public static function local(DateTimeInterface|string|null $moment): ?CarbonInterface
    {
        try {
            return blank($moment) ? null : Carbon::parse($moment)->setTimezone(self::zone());
        } catch (Throwable) {
            return null;
        }
    }
}
