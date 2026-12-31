<?php

namespace App\Support;

use App\Models\Redirect;

/** Yönlendirme kayıtlarını zincir bırakmadan son hedefe çözer. */
class RedirectResolver
{
    private const MAX_STEPS = 50;

    /** Kaynağın son hedefi; kayıt yoksa, döngü varsa veya hedef güvensizse null. */
    public function target(string $from): ?string
    {
        $current = $from;
        $seen = [];

        for ($step = 0; $step < self::MAX_STEPS; $step++) {
            $key = mb_strtolower($current);

            if (isset($seen[$key])) {
                return null;
            }

            $seen[$key] = true;
            $next = Redirect::query()->published()->where('from_path', $current)->value('to_path');

            if ($next === null) {
                return $step === 0 ? null : $current;
            }

            $next = SitePath::normalize($next);

            if ($next === null || SitePath::isReserved($next)) {
                return null;
            }

            $current = $next;
        }

        return null;
    }

    /**
     * Kaydedilmek istenen kural bir döngü oluşturur mu? Pasif kayıtlar da
     * sayılır; sonradan etkinleştirildiklerinde döngü çıkmamalı.
     */
    public function wouldLoop(string $from, string $to, ?int $ignoreId = null): bool
    {
        $map = Redirect::query()
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->pluck('to_path', 'from_path')
            ->mapWithKeys(fn ($target, $source) => [mb_strtolower($source) => mb_strtolower($target)])
            ->all();

        $start = mb_strtolower($from);
        $current = mb_strtolower($to);
        $seen = [];

        while (! isset($seen[$current])) {
            if ($current === $start) {
                return true;
            }

            $seen[$current] = true;

            if (! isset($map[$current])) {
                return false;
            }

            $current = $map[$current];
        }

        return true;
    }
}
