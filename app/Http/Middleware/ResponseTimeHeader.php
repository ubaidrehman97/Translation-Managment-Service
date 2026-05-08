<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResponseTimeHeader
{
    /**
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $start = hrtime(true);

        $response = $next($request);

        $elapsedMs = (hrtime(true) - $start) / 1_000_000;
        $response->headers->set('X-Response-Time-Ms', number_format($elapsedMs, 2, '.', ''));

        return $response;
    }
}

