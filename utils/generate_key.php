<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$file=dirname(__DIR__) . '/config/security.local.php';
if (is_file($file)) { echo "Ya existe la clave; se conserva.\n"; exit; }
$handle=fopen($file,'x');
if (!$handle) { fwrite(STDERR,"No se pudo crear la clave.\n"); exit(1); }
fwrite($handle,"<?php\nreturn ['app_key' => '" . bin2hex(random_bytes(32)) . "'];\n");
fclose($handle);
echo "Clave creada en config/security.local.php. Conserva este archivo al actualizar.\n";
