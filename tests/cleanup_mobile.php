<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
$root=dirname(__DIR__);
$base=realpath($root . '/tmp/integration');
$file=realpath($argv[1] ?? '');
if (!$base || !$file || !str_starts_with(strtolower($file),strtolower($base . DIRECTORY_SEPARATOR))) { exit(1); }
$state=json_decode(file_get_contents($file),true,512,JSON_THROW_ON_ERROR);
$run=basename(dirname($file));
$name=$state['database'] ?? '';
if (!preg_match('/^[a-f0-9]{12}$/D',$run) || $name!=='devshark_it_' . $run) { exit(1); }
$pdo=new PDO('mysql:host=127.0.0.1;port=3306;charset=utf8mb4',getenv('DEVSHARK_TEST_DB_USER') ?: 'root',getenv('DEVSHARK_TEST_DB_PASSWORD') ?: '',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$statement=$pdo->prepare('SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME=?');
$statement->execute([$name]);
if ($statement->fetchColumn()) { $pdo->exec('DROP DATABASE ' . $name); }
echo "Base temporal de pruebas eliminada: " . $name . "\n";
