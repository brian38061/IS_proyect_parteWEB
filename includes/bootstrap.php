<?php
declare(strict_types=1);
define('DEVSHARK_ROOT',dirname(__DIR__));
$GLOBALS['app_config']=require DEVSHARK_ROOT . '/config/app.php';
date_default_timezone_set($GLOBALS['app_config']['timezone']);
spl_autoload_register(static function (string $class): void {
    $prefix='DevShark\\';
    if (!str_starts_with($class,$prefix)) { return; }
    $parts=explode('\\',substr($class,strlen($prefix)));
    $roots=['Config'=>'config','Includes'=>'includes','Controllers'=>'controllers','Models'=>'models','Services'=>'services','Utils'=>'utils'];
    $root=$roots[array_shift($parts)] ?? null;
    if ($root !== null) {
        $file=DEVSHARK_ROOT . '/' . $root . '/' . implode('/',$parts) . '.php';
        if (is_file($file)) { require_once $file; }
    }
});
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/csrf.php';
if (PHP_SAPI !== 'cli') {
    ini_set('display_errors','0');
    ini_set('log_errors','1');
    ini_set('error_log',DEVSHARK_ROOT . '/tmp/php-error.log');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; style-src 'self'; script-src 'self'; img-src 'self' data:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
    header('Cache-Control: no-store');
    if (!defined('DEVSHARK_API')) {
        if (config('environment') === 'production' && (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS'] === 'off')) {
            $uri=(string)($_SERVER['REQUEST_URI'] ?? '/');
            $uri=preg_replace('/[\r\n].*/','',$uri) ?: '/';
            if (!str_starts_with($uri,'/')) { $uri='/'; }
            header('Location: https://devshark.com.mx' . $uri,true,307);
            exit;
        }
        $directory=DEVSHARK_ROOT . '/tmp/sessions';
        if (!is_dir($directory) && !mkdir($directory,0700,true) && !is_dir($directory)) {
            abort_page(503,'No se pudo iniciar la sesión','Revisa los permisos de escritura de tmp.');
        }
        session_save_path($directory);
        session_name('DEVSHARK_SESSION');
        if (!session_start([
            'use_strict_mode'=>true,'cookie_httponly'=>true,'cookie_samesite'=>'Lax',
            'cookie_secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'cookie_path'=>(config('base_path') ?: '') . '/',
        ])) { abort_page(503,'No se pudo iniciar la sesión','Revisa la configuración de sesiones del servidor.'); }
    }
}
