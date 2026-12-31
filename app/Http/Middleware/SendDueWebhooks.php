<?php

namespace App\Http\Middleware;

use App\Webhook\Outbox;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Zamanı gelmiş bildirim denemelerini yanıttan sonra başlatır. */
class SendDueWebhooks
{
    public function __construct(private readonly Outbox $outbox) {}

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(): void
    {
        $this->outbox->sendDueIfAny();
    }
}
