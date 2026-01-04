<?php
set_include_path(get_include_path() . PATH_SEPARATOR . realpath(__DIR__ . '/..'));

spl_autoload_extensions(".php");
spl_autoload_register(function ($class) {
    // publicフォルダにいるから一つ上に戻る
    $file = dirname(__FILE__, 2) . '/' . str_replace('\\', '/', $class) . '.php';
    include($file);
});

// Clientからのアクセステスト用
// header("Access-Control-Allow-Origin: *");

// PHP ビルトインサーバはルーター（index.php）が false を返したら静的ファイルを返す と実装されている
if (preg_match('/\.(?:png|jpg|jpeg|gif|js|css|html)$/', $_SERVER["REQUEST_URI"])) {
    return false;
}
$DEBUG = true;

$routes = include('Routing/routes.php');

// リクエストURIを解析してパスだけを取得
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = ltrim($path, '/');

if (isset($routes[$path])) {
    $route = $routes[$path];

    try {
        if (!($route instanceof Routing\Route)) throw new InvalidArgumentException("Invalid route type");

        $middlewareRegister = include('Middleware/middleware-register.php');

        $middlewares = array_merge($middlewareRegister['global'], array_map(fn($routeAlias) => $middlewareRegister['aliases'][$routeAlias], $route->getMiddleware()));

        $middlewareHandler = new \Middleware\MiddlewareHandler(array_map(fn($middlewareClass) => new $middlewareClass(), $middlewares));
        $renderer = $middlewareHandler->run($route->getCallback());

        foreach ($renderer->getFields() as $name => $value) {
            header("{$name}:{$value}");
        }
        print($renderer->getContent());
    } catch (Exception $e) {
        http_response_code(500);
        print("Internal error, please contact the admin.<br>");
        if ($DEBUG) print($e->getMessage());
    }
} else {
    // マッチするルートがない場合、404エラーを表示
    http_response_code(404);
    echo "404 Not Found: The requested route was not found on this server.";
}
