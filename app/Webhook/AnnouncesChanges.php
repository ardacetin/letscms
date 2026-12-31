<?php

namespace App\Webhook;

/** Sayfa ve haber değişikliklerini bildirimlere iletir. */
trait AnnouncesChanges
{
    protected static function bootAnnouncesChanges(): void
    {
        static::created(fn (self $record) => app(Outbox::class)->content($record));
        static::saving(fn (self $record) => $record->exists ? app(Outbox::class)->content($record) : null);
        static::deleting(fn (self $record) => app(Outbox::class)->content($record));
    }
}
