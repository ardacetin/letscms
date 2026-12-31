<?php

namespace App\Http\Requests\Twill;

use A17\Twill\Http\Requests\Admin\FileRequest;
use App\Support\Document;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Twill belge türünü yalnızca tarayıcıda denetler, adı ve boyutu da tarayıcıdan alır.
 * Bu sınıf türü içerikten doğrular, adı adreste sorun çıkarmayacak hâle getirir.
 */
class DocumentUploadRequest extends FileRequest
{
    protected function prepareForValidation(): void
    {
        $name = $this->input('qqfilename');
        $file = $this->file('qqfile');

        if (is_string($name) && $file instanceof UploadedFile && $file->isValid()) {
            $base = Str::limit(Str::slug(pathinfo($name, PATHINFO_FILENAME)), 120, '');
            $this->merge([
                'qqfilename' => ($base === '' ? 'belge' : $base).'.'.Str::lower(pathinfo($name, PATHINFO_EXTENSION)),
                'qqtotalfilesize' => $file->getSize(),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'qqfilename' => ['required', 'string'],
            'qqfile' => ['required', 'file', 'max:'.config('twill.file_library.filesize_limit') * 1024, function (string $attribute, mixed $value, Closure $fail) {
                $accepted = Document::TYPES[pathinfo((string) $this->input('qqfilename'), PATHINFO_EXTENSION)] ?? [];

                if (! $value instanceof UploadedFile || ! in_array($value->getMimeType(), $accepted, true)) {
                    $fail(__('Yalnızca şu belge türleri yüklenebilir: :extensions.', ['extensions' => implode(', ', array_keys(Document::TYPES))]));
                }
            }],
            'unique_folder_name' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]+$/'],
        ];
    }

    public function attributes(): array
    {
        return ['qqfile' => __('Belge'), 'qqfilename' => __('Dosya adı')];
    }
}
