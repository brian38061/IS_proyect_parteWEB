<?php
declare(strict_types=1);
// Sólo la base temporal creada por setup_mobile.php empty.
if (PHP_SAPI!=='cli') { exit(1); }
$root=dirname(__DIR__); $base=realpath($root.'/tmp/integration'); $file=realpath($argv[1] ?? '');
if (!$base || !$file || !str_starts_with(strtolower($file),strtolower($base.DIRECTORY_SEPARATOR))) { exit(1); }
$state=json_decode(file_get_contents($file),true,512,JSON_THROW_ON_ERROR);
$run=basename(dirname($file)); $db=$state['database'];
if (!preg_match('/^[a-f0-9]{12}$/D',$run) || $db!=='devshark_it_'.$run) { exit(1); }
$pdo=new PDO('mysql:host=127.0.0.1;port=3306;dbname='.$db.';charset=utf8mb4',getenv('DEVSHARK_TEST_DB_USER') ?: 'root',getenv('DEVSHARK_TEST_DB_PASSWORD') ?: '',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$schema=preg_replace('/CREATE DATABASE IF NOT EXISTS devshark[^;]*;/','',file_get_contents($root.'/database/schema.sql'));
$pdo->exec(str_replace('USE devshark;','',$schema));
$pdo->exec(str_replace('USE devshark;','',file_get_contents($root.'/database/seeds/catalogos.sql')));
$pdo->exec(file_get_contents($root.'/database/migrations/001_mobile_integration.sql'));
$pdo->exec("INSERT INTO academic_periods (id,name,starts_on,ends_on,status) VALUES (1,'LEGACY TEST','2026-01-01','2026-12-31','VIGENTE')");
$pdo->exec("INSERT INTO institutional_roster (id,unit_id,type_id,period_id,institutional_id,full_name,institutional_email) VALUES (1,1,1,1,'000001','Persona de prueba','legacy@example.test')");
$stmt=$pdo->prepare('INSERT INTO users (id,type_id,role_id,roster_id,full_name,login_id,email,password_hash,email_verified_at) VALUES (?,?,?,?,?,?,?,?,?)');
$hash=password_hash($state['password'],PASSWORD_DEFAULT);
$stmt->execute([1,4,1,null,'Administrador de prueba','admin-migration',null,$hash,null]);
$stmt->execute([2,1,3,1,'Propietario de prueba','owner:1:000001','legacy@example.test',$hash,null]);
$stmt->execute([3,1,3,1,'Propietario verificado de prueba','owner:1:000002','verified@example.test',$hash,'2026-01-01 00:00:00']);
$stmt=$pdo->prepare("INSERT INTO auth_sessions (user_id,channel,token_hash,expires_at) VALUES (?,'ANDROID',?,DATE_ADD(UTC_TIMESTAMP(6),INTERVAL 1 HOUR))");
foreach ([1,2,3] as $id) { $stmt->execute([$id,random_bytes(32)]); }
$stmt=$pdo->prepare("INSERT INTO email_verification_requests (user_id,purpose,secret_hash,expires_at) VALUES (2,'VERIFY',?,DATE_ADD(UTC_TIMESTAMP(6),INTERVAL 10 MINUTE))");
$stmt->execute([random_bytes(32)]);
$stmt=$pdo->prepare("INSERT INTO evidence_files (user_id,evidence_type,private_key,mime,bytes,sha256,uploaded_by) VALUES (2,'INE','migration-fixture','image/png',100,?,2)");
$stmt->execute([random_bytes(32)]);
$pdo->exec(file_get_contents($root.'/database/migrations/002_manual_owner_approval.sql'));
$owners=$pdo->query("SELECT id,institutional_id,owner_review_status FROM users WHERE role_id=3 ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
if (count($owners)!==2 || array_column($owners,'id')!=[2,3] || array_unique(array_column($owners,'owner_review_status'))!==['PENDING'] ||
    (int)$pdo->query('SELECT COUNT(*) FROM evidence_files WHERE user_id=2')->fetchColumn()!==1 ||
    (int)$pdo->query('SELECT COUNT(*) FROM auth_sessions WHERE user_id IN (2,3) AND revoked_at IS NULL')->fetchColumn()!==0 ||
    (int)$pdo->query('SELECT COUNT(*) FROM auth_sessions WHERE user_id=1 AND revoked_at IS NULL')->fetchColumn()!==1 ||
    (int)$pdo->query('SELECT COUNT(*) FROM email_verification_requests WHERE used_at IS NULL')->fetchColumn()!==0) {
    throw new RuntimeException('La migración no conservó los datos o no bloqueó las credenciales anteriores.');
}
echo "Migración validada: conserva IDs y documentos, exige aprobación y caduca códigos/sesiones anteriores.\n";
