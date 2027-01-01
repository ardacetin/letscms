<?php

namespace App\Enums;

/** İçerik türüne eklenebilen özel alanlar. */
enum EntryFieldType: string
{
    case Text = 'metin';
    case LongText = 'uzun-metin';
    case RichText = 'zengin-metin';
    case Number = 'sayi';
    case Date = 'tarih';
    case Moment = 'tarih-saat';
    case Select = 'secim';
    case Choices = 'coklu';
    case Toggle = 'evet-hayir';
    case Image = 'gorsel';
    case Gallery = 'galeri';
    case Document = 'belge';
    case Link = 'baglanti';
    case Email = 'eposta';
    case Phone = 'telefon';
    case Video = 'video';
    case Relation = 'iliski';
    case Group = 'grup';
    case Heading = 'baslik';

    public function label(): string
    {
        return match ($this) {
            self::Text => __('Kısa metin'),
            self::LongText => __('Uzun metin'),
            self::RichText => __('Zengin metin'),
            self::Number => __('Sayı'),
            self::Date => __('Tarih'),
            self::Moment => __('Tarih ve saat'),
            self::Select => __('Seçenekler (tek seçim)'),
            self::Choices => __('Seçenekler (çoklu seçim)'),
            self::Toggle => __('Evet / hayır'),
            self::Image => __('Görsel'),
            self::Gallery => __('Fotoğraf galerisi'),
            self::Document => __('Belge'),
            self::Link => __('Web adresi'),
            self::Email => __('E-posta'),
            self::Phone => __('Telefon'),
            self::Video => __('YouTube videosu'),
            self::Relation => __('Başka kayıtlarla ilişki'),
            self::Group => __('Tekrarlanan alan grubu'),
            self::Heading => __('Ara başlık'),
        };
    }

    public static function options(): array
    {
        return array_reduce(self::cases(), fn (array $all, self $type) => $all + [$type->value => $type->label()], []);
    }

    /** @return list<string> */
    public static function values(self ...$types): array
    {
        return array_column($types, 'value');
    }

    /** Her dilde ayrı yazılan türler. */
    public function isTranslatable(): bool
    {
        return in_array($this, [self::Text, self::LongText, self::RichText], true);
    }

    /** Medya kitaplığından seçilen türler; değeri kaydın verisinde değil medya bağlantılarında durur. */
    public function isMedia(): bool
    {
        return in_array($this, [self::Image, self::Gallery, self::Document], true);
    }

    /** Tekrarlanan grubun içinde kullanılabilen türler. */
    public function fitsInGroup(): bool
    {
        return ! $this->isMedia() && ! in_array($this, [self::RichText, self::Choices, self::Relation, self::Group, self::Heading, self::Video], true);
    }

    /** Sitede ad ve değer satırı olarak gösterilen türler; diğerleri kendi bölümünde durur. */
    public function isFact(): bool
    {
        return in_array($this, [self::Text, self::Number, self::Date, self::Moment, self::Select, self::Choices, self::Toggle, self::Link, self::Email, self::Phone], true);
    }

    /** Liste kartında gösterilebilen türler. */
    public function fitsOnCard(): bool
    {
        return $this->isFact();
    }
}
