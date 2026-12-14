<?php
declare(strict_types=1);

// Detectar la carpeta de instalación sin fijar el nombre usado en XAMPP.
$basePath = getenv('DEVSHARK_BASE_PATH');
$scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
$scriptDirectory = preg_replace('#/api/v1$#', '', $scriptDirectory) ?? '';
$detectedBasePath = in_array($scriptDirectory, ['.', '/'], true) ? '' : rtrim($scriptDirectory, '/');

$loopback = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$localHost = preg_match('/\A(?:localhost|127\.0\.0\.1|\[::1\])(?::[0-9]+)?\z/i', $_SERVER['HTTP_HOST'] ?? '') === 1;
$environment = getenv('DEVSHARK_ENV') ?: ((PHP_SAPI === 'cli' || ($loopback && $localHost)) ? 'local' : 'production');

return [
    'name' => 'DevShark',
    'tagline' => 'Seguridad sin compromisos',
    'base_path' => $basePath === false ? $detectedBasePath : rtrim($basePath, '/'),
    'timezone' => 'America/Mexico_City',
    'environment' => $environment,
    'allow_preview' => $environment === 'local',
    'session_timeout' => 1800,
];
