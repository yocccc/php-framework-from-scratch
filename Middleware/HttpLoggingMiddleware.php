<?php

namespace Middleware;

use Response\HTTPRenderer;


class HttpLoggingMiddleware implements Middleware
{
    public function handle(callable $next): HTTPRenderer
    {
        $start_time = microtime(true);

        error_log("URL: {$_SERVER['REQUEST_URI']}" .
            "METHOD: {$_SERVER['REQUEST_METHOD']}" .
            "Parameter: " . ($_SERVER['QUERY_STRING'] ?? 'none'));

        $response = $next();

        $end_time = microtime(true);
        $response_time = $end_time - $start_time;

        error_log("応答時間: " . $response_time . " 秒");

        return $response;
    }
}
