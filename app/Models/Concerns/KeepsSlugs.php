<?php

namespace App\Models\Concerns;

use A17\Twill\Models\Behaviors\HasSlug;

/**
 * Adres yalnızca içerik formundan (veya API'den) gelen kayıtla değişir. Twill, listeden yayımlama
 * gibi form dışı kayıtlarda adresi başlıktan yeniden üretir ve kapalı dillerin adresini düşürür.
 */
trait KeepsSlugs
{
    use HasSlug {
        handleSlugsOnSave as private rebuildSlugs;
    }

    public function handleSlugsOnSave(): void
    {
        if ($this->twillSlugData === [] && $this->slugs()->exists()) {
            return;
        }

        $closed = $this->slugs()->where('active', true)->whereNotIn('locale', getLocales())->pluck('id');
        $this->rebuildSlugs();
        $this->slugs()->whereKey($closed)->update(['active' => true]);
    }
}
