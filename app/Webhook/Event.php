<?php

namespace App\Webhook;

enum Event: string
{
    case Published = 'content.published';
    case Updated = 'content.updated';
    case Unpublished = 'content.unpublished';
    case Deleted = 'content.deleted';
    case FormSubmitted = 'form.submitted';
    case SettingsPublished = 'settings.published';
    case Test = 'test';

    public function label(): string
    {
        return match ($this) {
            self::Published => 'Sayfa veya haber yayımlandı',
            self::Updated => 'Yayındaki içerik değişti',
            self::Unpublished => 'İçerik yayından kaldırıldı',
            self::Deleted => 'Yayındaki içerik silindi',
            self::FormSubmitted => 'Form gönderildi (yazılanlar bildirime girmez)',
            self::SettingsPublished => 'Site ayarı yayımlandı',
            self::Test => 'Deneme',
        };
    }

    /** @return array<string, string> panelde seçilebilenler */
    public static function options(): array
    {
        return collect(self::cases())->reject(fn (self $event) => $event === self::Test)->mapWithKeys(fn (self $event) => [$event->value => $event->label()])->all();
    }
}
