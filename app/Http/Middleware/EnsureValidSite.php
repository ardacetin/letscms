<?php

namespace App\Http\Middleware;

use App\Site\Site;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class EnsureValidSite
{
    public function __construct(private readonly Site $site) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->site->isValid()) {
            Log::critical('Site açılamadı: '.$this->site->error());

            $hint = is_file(app()->environmentFilePath()) || app()->configurationIsCached()
                ? '' : ' .env.example dosyasını .env adıyla kopyalayıp veritabanı bilgilerini yazın.';

            return response('Site yapılandırması eksik.'.$hint, 503, [
                'Content-Type' => 'text/plain; charset=utf-8',
                'Retry-After' => '3600',
            ]);
        }

        return $next($request);
    }
}
