<?php

namespace App\Panel;

/** Liste ekranındaki yayın düğmesi gibi form dışı kayıtları da eşzamanlılık denetimine katar. */
trait TracksEdits
{
    protected static function bootTracksEdits(): void
    {
        static::saved(fn (self $record) => EditGuard::touch($record->getTable().':'.$record->getKey()));
    }
}
