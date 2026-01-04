<?php

namespace Middleware;

use Response\HTTPRenderer;

interface Middleware
{
    // ミドルウェアが$_POST、$_GET、$_COOKIE、$_SESSION などに直接アクセスする設計のため、Request を渡していない
    // 実務ではrequestを渡したほうがいい
    public function handle(callable $next): HTTPRenderer;
}
