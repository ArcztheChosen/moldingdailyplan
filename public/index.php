<?php

declare(strict_types=1);

// Front controller: every request that is not a real file ends up here (see public/.htaccess).
require __DIR__ . '/../app/bootstrap.php';

$routes = require __DIR__ . '/../routes/web.php';

// Path relative to the app folder, e.g. /moldingdailyplan/dashboard -> "dashboard".
$path = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
$base = trim(url(), '/');
if ($base !== '' && ($path === $base || str_starts_with($path, $base . '/'))) {
    $path = trim(substr($path, strlen($base)), '/');
}
$method = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];

try {
    Auth::start();
    if (isset($routes["$method /$path"])) {
        [$class, $action] = $routes["$method /$path"];
        $class::$action();
    } else {
        http_response_code(404);
        render('errors/404', ['title' => 'Page not found', 'noindex' => true]);
    }
} catch (Throwable $e) {
    error_log($e::class . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    render('errors/500', ['title' => 'Something went wrong', 'noindex' => true]); // details stay in the log
}
