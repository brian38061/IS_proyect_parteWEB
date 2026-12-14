<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/includes/bootstrap.php';
$run=bin2hex(random_bytes(6));
$database='devshark_it_' . $run;
$directory=DEVSHARK_ROOT . '/tmp/integration/' . $run;
mkdir($directory,0700,true);
$pdo=new PDO('mysql:host=127.0.0.1;port=3306;charset=utf8mb4',getenv('DEVSHARK_TEST_DB_USER') ?: 'root',getenv('DEVSHARK_TEST_DB_PASSWORD') ?: '',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$pdo->exec('CREATE DATABASE ' . $database . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$pdo->exec('USE ' . $database);
if (($argv[1] ?? '')==='empty') {
    $state=['database'=>$database,'run'=>$run,'directory'=>$directory,'password'=>'Test-' . bin2hex(random_bytes(12)),'guardPassword'=>'Guard-' . bin2hex(random_bytes(12)),'year'=>date('Y')];
    file_put_contents($directory . '/context.json',json_encode($state,JSON_THROW_ON_ERROR));
    echo $directory . '/context.json'; exit;
}

$sql=file_get_contents(DEVSHARK_ROOT . '/database/schema.sql');
$sql=preg_replace('/CREATE DATABASE IF NOT EXISTS devshark[^;]*;/','',$sql);
$sql=str_replace('USE devshark;','',$sql);
$pdo->exec($sql);
$pdo->exec(str_replace('USE devshark;','',file_get_contents(DEVSHARK_ROOT . '/database/seeds/catalogos.sql')));
$pdo->exec(file_get_contents(DEVSHARK_ROOT . '/database/migrations/001_mobile_integration.sql'));
$pdo->exec(file_get_contents(DEVSHARK_ROOT . '/database/migrations/002_manual_owner_approval.sql'));
$password='Test-' . bin2hex(random_bytes(12));
$guardPassword='Guard-' . bin2hex(random_bytes(12));
$query=$pdo->prepare("INSERT INTO users (type_id,role_id,full_name,login_id,password_hash,status) VALUES (4,1,'Administrador de prueba','admin-test',?,'ACTIVE')");
$query->execute([password_hash($password,PASSWORD_DEFAULT)]);
file_put_contents($directory . '/context.json',json_encode(['database'=>$database,'run'=>$run,'directory'=>$directory,'password'=>$password,'guardPassword'=>$guardPassword,'year'=>date('Y')],JSON_THROW_ON_ERROR));
echo $directory . '/context.json';
