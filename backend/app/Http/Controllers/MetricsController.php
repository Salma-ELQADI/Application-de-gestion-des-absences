<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class MetricsController
{
    public function __invoke()
    {
        try {
            DB::select('select 1');
            $db = 1;
        } catch (\Throwable $e) {
            $db = 0;
        }

        $lignes = [
            '# TYPE app_up gauge',
            'app_up 1',
            '# TYPE app_database_up gauge',
            "app_database_up $db",
            '# TYPE app_http_requests_total counter',
        ];

        foreach (['2xx', '3xx', '4xx', '5xx'] as $classe) {
            $total = (int) Cache::store('file')->get("metrics:http_$classe", 0);
            $lignes[] = "app_http_requests_total{status=\"$classe\"} $total";
        }

        return response(implode("\n", $lignes) . "\n", 200, [
            'Content-Type' => 'text/plain; version=0.0.4',
        ]);
    }
}
