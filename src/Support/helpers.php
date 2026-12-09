<?php
declare(strict_types=1);

/** Escape for HTML output (XSS protection). */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function config(string $key, $default = null)
{
    static $cfg = null;
    $cfg ??= require __DIR__ . '/../config.php';
    return $cfg[$key] ?? $default;
}

function url(string $route, array $params = []): string
{
    return 'index.php?' . http_build_query(array_merge(['route' => $route], $params));
}

function redirect(string $route, array $params = []): void
{
    header('Location: ' . url($route, $params));
    exit;
}

/** Value for re-populating a form field (already escaped). */
function old(array $data, string $key, string $default = ''): string
{
    $v = $data[$key] ?? $default;
    return e(is_scalar($v) ? (string)$v : $default);
}

function field_error(array $errors, string $key): string
{
    return isset($errors[$key])
        ? '<span class="error" role="alert">' . e($errors[$key]) . '</span>'
        : '';
}

function abort(int $code, string $message): void
{
    \App\Support\View::render('errors/error', ['title' => 'Error ' . $code, 'code' => $code, 'message' => $message], $code);
    exit;
}

/** Render a 404 page and stop (usable inside `?? abort404()`). */
function abort404()
{
    abort(404, 'The requested record was not found.');
}
