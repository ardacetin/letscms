<?php

namespace App\Http\Controllers\Twill;

use A17\Twill\Http\Controllers\Admin\MediaLibraryController as TwillMediaLibraryController;
use A17\Twill\Models\Media;
use App\Support\Svg;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

/** Panelden, API'den ve WordPress aktarımından gelen bütün görseller buradan geçer; SVG ham hâliyle saklanmaz. */
class MediaLibraryController extends TwillMediaLibraryController
{
    /**
     * @param  Request  $request
     * @return Media
     */
    public function storeFile($request)
    {
        $name = (string) $request->input('qqfilename');

        if (mb_strtolower(pathinfo($name, PATHINFO_EXTENSION)) === 'svg') {
            $file = $request->file('qqfile');
            $svg = Svg::clean((string) $file->getContent()) ?? abort(422);
            File::put($file->getPathname(), $svg['content']);
            $request->merge(['qqfilename' => pathinfo($name, PATHINFO_FILENAME).'.svg', 'width' => $svg['width'], 'height' => $svg['height']]);
        }

        return parent::storeFile($request);
    }
}
