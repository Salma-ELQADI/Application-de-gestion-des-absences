<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CompterRequetes
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if (! $request->is('metrics', 'up')) {
            $cle = 'metrics:http_' . intdiv($response->getStatusCode(), 100) . 'xx';
            Cache::store('file')->add($cle, 0);
            Cache::store('file')->increment($cle);
        }

        return $response;
    }
}
