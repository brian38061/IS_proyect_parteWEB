<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/includes/bootstrap.php';
use DevShark\Config\Database;
$login = mb_strtolower(trim($argv[1] ?? ''));
$name = trim($argv[2] ?? '');
$password = getenv('DEVSHARK_ADMIN_PASSWORD') ?: '';
if ($login === '' || mb_strlen($login) > 80 || $name === '' || mb_strlen($name) > 180 || strlen($password) < 12) {
    fwrite(STDERR, "Uso: php utils/create_admin.php identificador \"Nombre completo\"\nDefine DEVSHARK_ADMIN_PASSWORD con al menos 12 caracteres o usa utils/create_admin.ps1.\n");
    exit(1);
}
try {
    $pdo = Database::connect();
    $pdo->beginTransaction();
    $role = $pdo->query("SELECT id FROM roles WHERE code = 'SUPERADMINISTRADOR'")->fetchColumn();
    $type = $pdo->query("SELECT id FROM user_types WHERE code = 'STAFF'")->fetchColumn();
    if (!$role || !$type) { throw new RuntimeException('Faltan catálogos iniciales.'); }
    $statement = $pdo->prepare("INSERT INTO users (type_id,role_id,full_name,login_id,password_hash,status) VALUES (?,?,?,?,?,'ACTIVE')");
    $statement->execute([$type,$role,$name,$login,password_hash($password,PASSWORD_DEFAULT)]);
    $id = (int)$pdo->lastInsertId();
    \DevShark\Services\Audit\AuditService::record($id,'ADMIN_CREATED','users:' . $id,'SUCCESS');
    $pdo->commit();
    fwrite(STDOUT, "Superadministrador creado correctamente.\n");
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo->inTransaction()) { $pdo->rollBack(); }
    fwrite(STDERR, "No se pudo crear el administrador. Revisa conexión, catálogos e identificador único.\n");
    exit(1);
}
