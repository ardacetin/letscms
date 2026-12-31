<?php

namespace App\Http\Requests\Twill;

use A17\Twill\Http\Requests\Admin\MediaRequest;
use Closure;

/**
 * Twill izin verilen uzantıları yalnızca tarayıcıda denetler. Doğrudan istekle
 * SVG veya PHP yüklenmesini bu sınıf engeller (PanelServiceProvider'da bağlanır).
 */
class MediaUploadRequest extends MediaRequest
{
    public function rules(): array
    {
        $extensions = config('twill.media_library.allowed_extensions');

        return [
            'qqfilename' => ['required', 'string', 'max:190', function (string $attribute, mixed $value, Closure $fail) use ($extensions) {
                $extension = mb_strtolower(pathinfo((string) $value, PATHINFO_EXTENSION));

                // "x.php.jpg" bazı Apache ayarlarında betik olarak çalışır.
                if (! in_array($extension, $extensions, true) || preg_match('/\.(ph|cgi|pl|py|sh|asp|js|htm)[^.]*\./i', (string) $value)) {
                    $fail(__('Yalnızca şu görsel türleri yüklenebilir: :extensions.', ['extensions' => implode(', ', $extensions)]));
                }
            }],
            // Uzantıya değil dosyanın içeriğine bakar.
            'qqfile' => [
                'required', 'file', 'mimes:'.implode(',', $extensions),
                'max:'.config('twill.media_library.filesize_limit') * 1024,
                'dimensions:min_width=1,min_height=1',
            ],
            'unique_folder_name' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]+$/'],
        ];
    }

    public function attributes(): array
    {
        return ['qqfile' => __('Görsel'), 'qqfilename' => __('Dosya adı')];
    }
}
