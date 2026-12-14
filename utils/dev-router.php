<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli-server') { http_response_code(404); exit; }
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
if (str_contains($path, "\0") || str_contains($path, '\\') || str_contains($path, '..')) {
    http_response_code(404); exit;
}
$root = dirname(__DIR__);
if ($path === '/setup.php') { require $root . '/setup.php'; return true; }
if (in_array($path, ['/', '/index.php'], true)) { require $root . '/index.php'; return true; }
if (str_starts_with($path, '/api/v1/')) { require $root . '/api/v1/index.php'; return true; }
if (preg_match('#^/(css|js|img)/[a-zA-Z0-9_/.-]+\.(css|js|svg|png|jpg|ico|woff2?)$#', $path)
    && is_file($root . $path)) { return false; }
http_response_code(404);
echo 'Not found';
return true;
