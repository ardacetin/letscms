<?php

namespace App\Http\Middleware;

use App\Settings\Runtime;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Panelde yayımlanan ayarları isteğin başında uygular. */
class ApplySiteSettings
{
    public function __construct(private readonly Runtime $runtime) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->runtime->refresh();

        return $next($request);
    }
}
