<?php

namespace App\Repositories\Concerns;

use A17\Twill\Models\Contracts\TwillModelContract;
use App\Models\Article;
use App\Models\Entry;
use App\Models\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Sayfa ve haberin kopyası taslaktır; kendi adını ve adresini alır. */
trait CopiesContent
{
    /** Tek adım başarısız olursa yarım kopya kalmaz. */
    public function duplicate(int|string $id, string $titleColumnKey = 'title'): ?TwillModelContract
    {
        return DB::transaction(fn () => parent::duplicate($id, $titleColumnKey));
    }

    public function afterDuplicate(TwillModelContract $old, TwillModelContract $new): void
    {
        /** @var Page|Article|Entry $new */
        parent::afterDuplicate($old, $new);

        foreach ($new->load('translations')->translations as $translation) {
            if (filled($translation->title)) {
                $translation->update(['title' => Str::limit($translation->title, 180, '').' '.__('(kopya)', [], $translation->locale)]);
            }
        }

        // Tek kullanımlık düzenler (ana sayfa, haber listesi, iletişim) sitede ikinci kez bulunamaz.
        $new->forceFill(['published' => false] + ($new instanceof Page
            ? ($new->templateEnum()->isUnique() ? ['template' => 'standard'] : [])
            : ['publish_start_date' => now()]))->save();
        $new->setSlugs();
    }
}
