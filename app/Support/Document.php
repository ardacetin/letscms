<?php

namespace App\Support;

use A17\Twill\Models\Block;
use A17\Twill\Models\File;
use A17\Twill\Services\FileLibrary\FileService;
use App\Models\Entry;

/** Belge kütüphanesindeki dosyanın kabul edilen türleri ve sitedeki bağlantısı. */
class Document
{
    /** Eski Office dosyaları ile kimi üreticinin sıkıştırılmış belgeleri genel türle de tanınır. */
    private const OLE = ['application/vnd.ms-office', 'application/x-ole-storage', 'application/CDFV2'];

    public const TYPES = [
        'pdf' => ['application/pdf'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip'],
        'odt' => ['application/vnd.oasis.opendocument.text', 'application/zip'],
        'ods' => ['application/vnd.oasis.opendocument.spreadsheet', 'application/zip'],
        'odp' => ['application/vnd.oasis.opendocument.presentation', 'application/zip'],
        'doc' => ['application/msword', ...self::OLE],
        'xls' => ['application/vnd.ms-excel', ...self::OLE],
        'ppt' => ['application/vnd.ms-powerpoint', ...self::OLE],
    ];

    /**
     * Bloktaki veya kayıttaki belgenin geçerli dildeki dosyası; o dilde dosya yoksa ana dildeki.
     *
     * @return array{url: string, type: string, size: string, language: ?string}|null
     */
    public static function for(Block|Entry $block, string $role): ?array
    {
        $locale = app()->getLocale();
        $default = (string) config('site.default_locale');
        $file = $block->fileObject($role, $locale);
        $language = null;

        if ($file === null && $locale !== $default && $file = $block->fileObject($role, $default)) {
            $language = $default;
        }

        return $file === null ? null : [
            'url' => self::url($file),
            'type' => strtoupper(pathinfo((string) $file->filename, PATHINFO_EXTENSION)),
            'size' => self::size((int) $file->getRawOriginal('size')),
            'language' => $language,
        ];
    }

    /** Alan adından bağımsız adres: site ve panel farklı adresle açılsa da çalışır. */
    public static function url(File $file): string
    {
        return (string) parse_url((string) FileService::getUrl($file->uuid), PHP_URL_PATH);
    }

    private static function size(int $bytes): string
    {
        $separator = app()->getLocale() === 'en' ? '.' : ',';
        $megabytes = $bytes / 1024 / 1024;

        return $megabytes < 1
            ? max(1, (int) round($bytes / 1024)).' KB'
            : rtrim(rtrim(number_format($megabytes, 1, $separator, ''), '0'), $separator).' MB';
    }
}
