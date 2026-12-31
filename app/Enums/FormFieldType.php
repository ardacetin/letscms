<?php

namespace App\Enums;

enum FormFieldType: string
{
    case Name = 'ad';
    case Text = 'metin';
    case Message = 'uzun-metin';
    case Email = 'eposta';
    case Phone = 'telefon';
    case Address = 'adres';
    case Url = 'web';
    case Select = 'liste';
    case Radio = 'secim';
    case Choices = 'coklu';
    case Checkbox = 'onay';
    case Number = 'sayi';
    case Date = 'tarih';
    case Time = 'saat';
    case Rating = 'puan';
    case Scale = 'olcek';
    case File = 'dosya';
    case Newsletter = 'bulten';
    case Quiz = 'guvenlik';
    case Hidden = 'gizli';
    case Section = 'baslik';
    case Page = 'sayfa';

    public function label(): string
    {
        return match ($this) {
            self::Name => __('Ad soyad'),
            self::Text => __('Tek satır metin'),
            self::Message => __('Uzun metin'),
            self::Email => __('E-posta'),
            self::Phone => __('Telefon'),
            self::Address => __('Posta adresi'),
            self::Url => __('Web adresi'),
            self::Select => __('Açılır liste (tek seçim)'),
            self::Radio => __('Seçenekler (tek seçim)'),
            self::Choices => __('Seçenekler (çoklu seçim)'),
            self::Checkbox => __('Onay kutusu'),
            self::Number => __('Sayı'),
            self::Date => __('Tarih'),
            self::Time => __('Saat'),
            self::Rating => __('Yıldızla puan'),
            self::Scale => __('Sayısal ölçek'),
            self::File => __('Dosya yükleme'),
            self::Newsletter => __('Bülten onayı'),
            self::Quiz => __('Güvenlik sorusu'),
            self::Hidden => __('Gizli alan'),
            self::Section => __('Ara başlık ve açıklama'),
            self::Page => __('Yeni adım (sayfa sonu)'),
        };
    }

    public function inputType(): string
    {
        return match ($this) {
            self::Email => 'email',
            self::Phone => 'tel',
            self::Number => 'number',
            self::Date => 'date',
            self::Time => 'time',
            default => 'text',
        };
    }

    public function autocomplete(): ?string
    {
        return match ($this) {
            self::Name => 'name',
            self::Email => 'email',
            self::Phone => 'tel',
            self::Address => 'street-address',
            self::Url => 'url',
            default => null,
        };
    }

    public function maxLength(): int
    {
        return match ($this) {
            self::Message => 5000,
            self::Address => 500,
            self::Phone => 40,
            default => 190,
        };
    }

    /** Ziyaretçinin yazabileceği karakter sayısı panelden kısaltılabilir. */
    public function isText(): bool
    {
        return in_array($this, [self::Name, self::Text, self::Message, self::Email, self::Phone, self::Address, self::Url], true);
    }

    public function hasOptions(): bool
    {
        return in_array($this, [self::Select, self::Radio, self::Choices], true);
    }

    /** Birden çok denetimden oluşan soru; adı <legend> olur. */
    public function isGroup(): bool
    {
        return in_array($this, [self::Radio, self::Choices, self::Rating, self::Scale], true);
    }

    /** Yalnızca formu düzenler, yanıtı yoktur. */
    public function isLayout(): bool
    {
        return in_array($this, [self::Section, self::Page], true);
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return array_column(array_map(fn (self $type) => [$type->value, $type->label()], self::cases()), 1, 0);
    }

    /** @return list<string> verilen türlerin kayıtlı adları */
    public static function values(self ...$types): array
    {
        return array_map(fn (self $type) => $type->value, $types);
    }
}
