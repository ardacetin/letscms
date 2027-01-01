<?php

namespace App\Http\Middleware;

use App\Forms\Entries;
use App\Webhook\Outbox;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Cron'un yerine geçer: zamanı gelmiş bildirim denemelerini ve silmeleri yanıttan sonra başlatır. */
class RunDueWork
{
    public function __construct(private readonly Outbox $outbox, private readonly Entries $entries) {}

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(): void
    {
        $this->outbox->sendDueIfAny();
        $this->entries->pruneIfDue();
    }
}
