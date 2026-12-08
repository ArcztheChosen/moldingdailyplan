<?php

declare(strict_types=1);

/** Read a value from .env (loaded in app/bootstrap.php). */
function env(string $key, ?string $default = null): ?string
{
    return Env::get($key, $default);
}

/** Send the browser to another page of the app and stop. */
function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/** Send a JSON answer and stop. */
function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

/** Hidden CSRF field for every POST form. */
/** A person's initials and name in a table cell (the Settings and Stock tables), "—" for nobody. */
function who_badge(?string $name): string
{
    return (string) $name === '' ? '—' : '<span class="who"><span class="who-initials" aria-hidden="true">' . e(PlannerActivity::initials($name)) . '</span>' . e($name) . '</span>';
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Auth::csrfToken()) . '">';
}

/**
 * Render views/{$page}.php inside views/layouts/{$layout}.php.
 * $data may hold: title, description, script (JS file name), noindex, alertType, alertMessage.
 */
function render(string $page, array $data = [], string $layout = 'auth'): void
{
    $app = require __DIR__ . '/../Config/app.php';
    $data += [
        'title' => $app['name'], 'description' => $app['name'], 'script' => null,
        'noindex' => false, 'alertType' => '', 'alertMessage' => '',
    ];
    extract($data, EXTR_SKIP);
    require __DIR__ . '/../../views/layouts/' . $layout . '.php';
}

/** Escape anything that is printed into HTML. */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/** Path from the web root; works even when the app lives in a subfolder (e.g. /moldingdailyplan/public). */
function url(string $path = ''): string
{
    $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    // The root .htaccess hides /public, so it must not appear in links.
    $base = preg_replace('#/public$#', '', $base);

    return $base . '/' . ltrim($path, '/');
}

/** URL of a file in public/assets, with ?v= so the browser refreshes its cache when the file changes. */
function asset(string $path): string
{
    $file = __DIR__ . '/../../public/assets/' . ltrim($path, '/');

    return url('assets/' . ltrim($path, '/')) . '?v=' . (is_file($file) ? filemtime($file) : 0);
}
