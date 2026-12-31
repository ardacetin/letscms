<?php

namespace App\Http\Controllers\Api;

use App\Api\Access;
use App\Api\ContentStore;
use App\Api\Operations;
use App\Api\Scope;
use App\Enums\PanelAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

/** REST yollarını ortak işlemlere bağlar. İşlemin adı yolun "operation" değerindedir. */
class RestController
{
    public function __construct(private readonly Operations $operations) {}

    public function __invoke(Request $request): JsonResponse
    {
        $route = array_diff_key($request->route()->parameters(), ['operation' => 1]);
        $operation = $request->route('operation');

        // Adresteki tür ve numara, gövdeyle değiştirilemez.
        return response()->json($this->operations->run($operation, $route + $request->all()), $operation === 'create_content' ? 201 : 200);
    }

    public function upload(Request $request, ContentStore $content, Access $access): JsonResponse
    {
        $access->require(Scope::WriteContent, PanelAction::Edit);
        $file = $request->file('file');
        $alt = $request->input('alt_text');

        return response()->json($content->upload($file instanceof UploadedFile ? $file : null, is_string($alt) ? $alt : null), 201);
    }
}
