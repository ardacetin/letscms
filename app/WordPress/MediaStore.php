<?php

namespace App\WordPress;

use A17\Twill\Http\Controllers\Admin\FileLibraryController;
use A17\Twill\Http\Controllers\Admin\MediaLibraryController;
use A17\Twill\Models\File as LibraryFile;
use A17\Twill\Models\Media;
use A17\Twill\Repositories\MediaRepository;
use App\Http\Requests\Twill\DocumentUploadRequest;
use App\Http\Requests\Twill\MediaUploadRequest;
use App\Support\Document;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

/** Eski sitenin dosyasını, panelden yüklenen dosyayla aynı denetimlerden geçirip medya kütüphanesine ekler. */
class MediaStore
{
    /** Tarayıcıların çoğunun açtığı ama kütüphanenin kabul etmediği görseller WebP'ye çevrilir. */
    private const CONVERTED = ['avif', 'bmp'];

    private const MAX_PIXELS = 60_000_000;

    public function __construct(private readonly Files $files, private readonly Fetcher $fetcher, private readonly MediaRepository $medias) {}

    /**
     * @param  array<string, string>  $alt  dil => alternatif metin
     * @param  array<string, string>  $caption
     * @param  bool  $online  eski site yanıt vermiyorsa yalnızca yüklenen arşive bakılır
     */
    public function store(string $url, array $alt = [], array $caption = [], bool $online = true): Media|LibraryFile
    {
        $name = basename(rawurldecode((string) parse_url(str_starts_with($url, '//') ? "https:$url" : $url, PHP_URL_PATH)));
        $extension = Str::lower(pathinfo($name, PATHINFO_EXTENSION));
        $extension = in_array($extension, ['jpe', 'jfif'], true) ? 'jpg' : $extension;
        $isDocument = isset(Document::TYPES[$extension]);

        if (! $isDocument && ! in_array($extension, [...config('twill.media_library.allowed_extensions'), ...self::CONVERTED], true)) {
            throw new ImportFailed(__('Bu dosya türü (.:type) sitede kullanılamıyor.', ['type' => Str::limit($extension, 10) ?: '?']));
        }

        $temporary = tempnam(sys_get_temp_dir(), 'wp-') ?: throw new ImportFailed(__('Geçici dosya açılamadı.'));

        try {
            if (! $this->files->upload($url, $temporary)) {
                $online ? $this->fetcher->download($url, $temporary) : throw new ImportFailed(__('Eski site yanıt vermediği için dosya alınamadı.'));
            }

            clearstatcache(true, $temporary);
            filesize($temporary) <= Fetcher::LIMIT || throw new ImportFailed(Fetcher::tooLarge());
            $base = Str::limit(Str::slug(pathinfo($name, PATHINFO_FILENAME)), 120, '') ?: 'dosya';

            if ($isDocument) {
                return $this->document($temporary, "$base.$extension");
            }

            if (in_array($extension, self::CONVERTED, true)) {
                $this->convert($temporary);
                $extension = 'webp';
            }

            return $this->image($temporary, "$base.$extension", $alt, $caption);
        } finally {
            File::delete($temporary);
        }
    }

    private function image(string $file, string $name, array $alt, array $caption): Media
    {
        $request = $this->request($file, $name);
        $this->check($request, (new MediaUploadRequest)->rules());
        [$width, $height] = getimagesize($file) ?: [0, 0];
        $width * $height <= self::MAX_PIXELS || throw new ImportFailed(__('Görselin piksel sayısı çok büyük.'));
        $media = app(MediaLibraryController::class)->storeFile($request);

        if ($texts = array_filter(['alt_text' => array_filter($alt), 'caption' => array_filter($caption)])) {
            $this->medias->update($media->id, $texts);
        }

        return $media;
    }

    private function document(string $file, string $name): LibraryFile
    {
        $request = $this->request($file, $name);
        $request->merge(['qqtotalfilesize' => filesize($file)]);
        $rules = DocumentUploadRequest::createFrom($request);
        $this->check($request, $rules->rules());

        return app(FileLibraryController::class)->storeFile($request);
    }

    private function request(string $file, string $name): Request
    {
        return Request::create('/', 'POST', ['qqfilename' => $name, 'unique_folder_name' => (string) Str::uuid()], files: ['qqfile' => new UploadedFile($file, $name, test: true)]);
    }

    /** Boyut sınırı tarayıcıdan yükleme içindir; aktarımın kendi sınırı vardır. */
    private function check(Request $request, array $rules): void
    {
        $rules['qqfile'] = array_filter($rules['qqfile'], fn (mixed $rule) => ! is_string($rule) || ! str_starts_with($rule, 'max:'));

        if (Validator::make($request->all(), $rules)->fails()) {
            throw new ImportFailed(__('Dosyanın içeriği uzantısıyla uyuşmuyor; alınmadı.'));
        }
    }

    private function convert(string $file): void
    {
        [$width, $height] = @getimagesize($file) ?: [0, 0];
        $image = $width * $height <= self::MAX_PIXELS / 2 ? @imagecreatefromstring((string) file_get_contents($file)) : false;

        try {
            $image !== false && imagepalettetotruecolor($image) && imagesavealpha($image, true) && imagewebp($image, $file, 85) || throw new ImportFailed(__('Görsel dönüştürülemedi.'));
        } catch (Throwable) {
            throw new ImportFailed(__('Görsel dönüştürülemedi.'));
        }
    }
}
