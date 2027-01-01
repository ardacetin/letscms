<?php

use App\Http\Controllers\Api\McpController;
use App\Http\Controllers\Api\RestController;
use App\Http\Middleware\AuthenticateApi;
use Illuminate\Support\Facades\Route;

// Adresler /api ile başlar. Kapsamlar App\Api\Operations içinde, sözleşme docs/api.md dosyasındadır.
Route::prefix('v1')->middleware(AuthenticateApi::class.':api')->group(function () {
    $route = fn (string $method, string $path, string $operation) => Route::match([$method], $path, RestController::class)->defaults('operation', $operation);

    $route('get', '/', 'get_site');

    Route::where(['type' => 'pages|articles|entries', 'id' => '[0-9]{1,18}'])->group(function () use ($route) {
        $route('get', '{type}', 'list_content');
        $route('post', '{type}', 'create_content');
        $route('get', '{type}/{id}', 'get_content');
        $route('patch', '{type}/{id}', 'update_content');
        $route('delete', '{type}/{id}', 'delete_content');
        $route('post', '{type}/{id}/publish', 'publish_content');
        $route('post', '{type}/{id}/unpublish', 'unpublish_content');
    });

    $route('get', 'types', 'list_types');
    $route('get', 'media', 'list_media');
    Route::post('media', [RestController::class, 'upload']);

    $route('get', 'settings', 'list_settings');
    $route('get', 'settings/{section}', 'get_settings');
    $route('patch', 'settings/{section}', 'draft_settings');

    Route::fallback(fn () => abort(404));
});

Route::post('mcp', McpController::class)->middleware(AuthenticateApi::class.':mcp');
Route::match(['get', 'delete'], 'mcp', [McpController::class, 'notAllowed'])->middleware(AuthenticateApi::class.':mcp');
