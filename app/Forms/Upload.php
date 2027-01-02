<?php

namespace App\Forms;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/** Dosya alanının sınırları. Dosya bildirim e-postasına eklenir; panelde saklanacaksa şifreli kopyası App\Forms\Entries içinde durur. */
class Upload
{
    /** E-posta servislerinin ortak sınırının altında kalan toplam (MB). */
    private const TOTAL = 10;

    public const KINDS = [
        'belge' => ['pdf', 'doc', 'docx', 'odt', 'xls', 'xlsx', 'ods'],
        'gorsel' => ['jpg', 'jpeg', 'png', 'webp', 'heic'],
    ];

    /** Uzantısı değiştirilmiş betik ve programlar elenir; eski Office dosyaları genel türlerle de tanınabilir. */
    public const MIME_TYPES = [
        'application/pdf', 'application/msword', 'application/vnd.ms-excel', 'application/vnd.ms-office', 'application/x-ole-storage', 'application/CDFV2', 'application/zip',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.oasis.opendocument.text', 'application/vnd.oasis.opendocument.spreadsheet', 'image/jpeg', 'image/png', 'image/webp', 'image/heic', 'image/heif',
    ];

    /** @return list<string> */
    public static function extensions(string $kind): array
    {
        return self::KINDS[$kind] ?? array_merge(...array_values(self::KINDS));
    }

    /** Panelde seçilen sınır sunucunun izin verdiğinden büyük olamaz. */
    public static function limit(int $megabytes): int
    {
        return max(1, min($megabytes, self::total(), self::server()));
    }

    /** Sunucunun PHP ayarlarının kabul ettiği en büyük dosya (MB). cPanel'de varsayılan 2'dir. */
    public static function server(): int
    {
        return max(1, intdiv((int) UploadedFile::getMaxFilesize(), 1024 * 1024));
    }

    /** Bir gönderimdeki bütün dosyaların toplamı (MB). */
    public static function total(): int
    {
        $post = ini_parse_quantity((string) ini_get('post_max_size'));

        return $post > 0 ? max(1, min(self::TOTAL, intdiv($post, 1024 * 1024) - 1)) : self::TOTAL;
    }

    /** Ziyaretçinin yazdığı dosya adının e-postada görünecek hâli. */
    public static function name(UploadedFile $file): string
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $name = trim((string) preg_replace('/[^\pL\pM\pN ._()-]+/u', '-', pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)), ' .-');

        return Str::limit($name === '' ? 'dosya' : $name, 80, '').'.'.$extension;
    }
}
