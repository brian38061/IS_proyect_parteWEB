<?php
declare(strict_types=1);

// db.local.php contiene los datos de cPanel. Las variables explícitas permiten
// ejecutar pruebas/desarrollo con otra base sin modificar esos datos.
$config = [
    'host' => 'devshark.com.mx',
    'port' => '3306',
    'database' => 'DevSharkMotos',
    'username' => 'root',
    'password' => '',
    'charset' => 'utf8mb4',
];
$localFile = __DIR__ . '/db.local.php';
if (is_file($localFile)) {
    $local = require $localFile;
    if (!is_array($local)) { throw new RuntimeException('La configuración de datos no es válida.'); }
    $config = array_replace($config,$local);
}
foreach (['host'=>'HOST','port'=>'PORT','database'=>'NAME','username'=>'USER','password'=>'PASSWORD'] as $key=>$suffix) {
    $value = getenv('DEVSHARK_DB_' . $suffix);
    if ($value !== false) { $config[$key] = $value; }
}
return $config;
