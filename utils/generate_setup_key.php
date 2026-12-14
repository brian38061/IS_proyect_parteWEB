<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
$root=dirname(__DIR__);
$file=$root . '/config/setup.local.php';
$output=$root . '/outputs/CLAVE_INSTALACION.txt';
$current=is_file($file) ? require $file : [];
$key=$current['setup_key'] ?? null;
if (!$key && is_file($output) && preg_match('/^([a-f0-9]{64})$/m',file_get_contents($output),$match)) { $key=$match[1]; }
if (!$key && isset($current['setup_key_hash'])) { fwrite(STDERR,"No se encontró la clave original de instalación. Conserva el archivo privado entregado.\n"); exit(1); }
$key=$key ?: bin2hex(random_bytes(32));
if (isset($current['setup_key_hash']) && !hash_equals($current['setup_key_hash'],hash('sha256',$key))) { fwrite(STDERR,"La clave local no coincide con su hash.\n"); exit(1); }
file_put_contents($file,"<?php\nreturn ['setup_key_hash' => '" . hash('sha256',$key) . "'];\n");
file_put_contents($output,"Clave privada de instalación de DevShark\n\n" . $key . "\n\nEscríbela en https://devshark.com.mx/setup.php junto con los datos de cPanel.\nEste archivo se conserva en tu equipo; el paquete web contiene sólo su hash.\n");
echo "Clave de instalación preparada. Su valor permanece en outputs/CLAVE_INSTALACION.txt.\n";
