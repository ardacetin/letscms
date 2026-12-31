<?php

namespace App\Http\Controllers\Twill;

use App\Http\Controllers\Front\ContentController;
use App\Settings\Runtime;
use App\Settings\Settings;
use App\Support\PreviewResponse;
use App\Support\SitePath;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** Kaydedilmiş taslaklarla gerçek sayfalar. Siteyi, izinleri ve dış servisleri etkilemez. */
class PreviewController
{
    public function __construct(private readonly Settings $settings, private readonly Runtime $runtime) {}

    /** 390, 768 ve 1440 piksel genişliklerde önizleme çerçevesi. */
    public function frame(Request $request): View
    {
        $path = SitePath::normalize((string) $request->query('yol', '/')) ?? '/';

        return view('panel.frame', [
            'title' => __('Taslak önizlemesi'),
            'source' => PreviewResponse::address(SitePath::isReserved($path) ? '/' : $path),
            'drafts' => $this->settings->drafts() !== [],
        ]);
    }

    public function page(Request $request, string $path = ''): Response
    {
        $this->settings->previewFor($request->user('twill_users'));
        $this->runtime->apply();

        $inner = Request::create('/'.ltrim($path, '/'), 'GET', $request->query());
        $inner->setLaravelSession($request->session());

        try {
            $response = app(ContentController::class)($inner);
        } catch (HttpException $exception) {
            $code = $exception->getStatusCode();
            $response = response()->view(view()->exists("errors.$code") ? "errors.$code" : 'errors.404', [], $code);
        }

        return PreviewResponse::make($response);
    }
}
