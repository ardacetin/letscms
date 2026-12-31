<?php

namespace App\Assistant;

/** Panelden istenebilen işler. Değer, düzenleyicinin gönderdiği addır. */
enum Task: string
{
    case Write = 'yaz';
    case Derive = 'sayfadan';
    case Proofread = 'duzelt';
    case Simplify = 'sade';
    case Shorten = 'kisalt';
    case Expand = 'uzat';
    case Summarize = 'ozetle';
    case Seo = 'seo';
    case Custom = 'ozel';
    case Translate = 'cevir';
    case Describe = 'gorsel';

    public function label(): string
    {
        return match ($this) {
            self::Write => __('Yeni metin yaz'),
            self::Derive => __('Sayfanın içeriğinden yaz'),
            self::Proofread => __('Yazım ve dil bilgisini düzelt'),
            self::Simplify => __('Sadeleştir'),
            self::Shorten => __('Kısalt'),
            self::Expand => __('Genişlet'),
            self::Summarize => __('Özetle'),
            self::Seo => __('Arama motorlarına uygun hâle getir'),
            self::Custom => __('Tarif ettiğim gibi değiştir'),
            self::Translate => __('Başka dilden çevir'),
            self::Describe => __('Görselden alternatif metin yaz'),
        };
    }

    /** @return array<string, array{ad: string, bos: bool, istek: bool}> düzenleyicinin iş listesi */
    public static function menu(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $task) => [
            $task->value => ['ad' => $task->label(), 'bos' => $task->startsEmpty(), 'istek' => $task->needsInstruction()],
        ])->all();
    }

    /** İş yalnızca kullanıcının tarifiyle yapılabilir. */
    public function needsInstruction(): bool
    {
        return in_array($this, [self::Write, self::Custom], true);
    }

    /** Alanda metin yokken de istenebilir. */
    public function startsEmpty(): bool
    {
        return in_array($this, [self::Write, self::Derive, self::Describe], true);
    }

    /** Servise giden iş tarifi. Panel metni değildir; çevrilmez. */
    public function brief(): string
    {
        return match ($this) {
            self::Write => 'Her öğe için, kullanıcının isteğine uyan yeni bir metin yaz. Öğede metin varsa yerine geçecek metni yaz.',
            self::Derive => 'Her öğenin metnini yalnızca "sayfa" içindeki bilgilerden yaz. Metin, öğenin adında yazan işi görsün: başlık başlık gibi, özet özet gibi, SEO açıklaması arama sonucunda tıklatan tek bir açıklama gibi.',
            self::Proofread => 'Yazım, noktalama ve dil bilgisi hatalarını düzelt. Anlamı, üslubu ve cümle sırasını değiştirme. Hata yoksa metni aynen döndür.',
            self::Simplify => 'Metni herkesin ilk okuyuşta anlayacağı sade cümlelerle yeniden yaz. Hiçbir bilgiyi atma.',
            self::Shorten => 'Metni, bilgi kaybetmeden belirgin biçimde kısalt.',
            self::Expand => 'Metni, var olan bilgileri açarak genişlet. Yeni olgu, sayı veya iddia ekleme.',
            self::Summarize => 'Metni özetle: en önemli bilgi önde, birkaç cümle.',
            self::Seo => 'Metni arama motorlarına uygun hâle getir: konuyu anlatan ifadeyi başa al, insanların arayacağı doğal sözcükleri kullan, uzun metni ara başlıklara böl. Anahtar sözcük yığma, okunurluğu bozma, yeni bilgi ekleme.',
            self::Custom => 'Metni, kullanıcının isteğine göre değiştir. İsteğin değinmediği yerleri koru.',
            self::Translate => 'Metni yayına hazır, doğal bir dille çevir. Biçimi, bağlantı adreslerini, özel adları, sayıları ve {süslü ayraç} içindeki yer tutucuları aynen koru.',
            self::Describe => 'Ekteki görseli göremeyen birine anlatan alternatif metin yaz: tek cümle, en çok 125 karakter, "görsel" veya "fotoğraf" sözcüğüyle başlama. Kişilerin kimliğini tahmin etme. Görselde okunan yazı önemliyse ekle.',
        };
    }
}
