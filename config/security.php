<?php
declare(strict_types=1);
$key = getenv('DEVSHARK_APP_KEY');
if (!$key && is_file(__DIR__ . '/security.local.php')) { $local = require __DIR__ . '/security.local.php'; $key = $local['app_key'] ?? ''; }
if (!is_string($key) || strlen($key) < 64) {
    throw new \DevShark\Utils\ApiException(503, 'APP_KEY_MISSING', 'Falta configurar la clave del servidor. Consulta la guía de instalación.');
}
return ['app_key' => $key];
