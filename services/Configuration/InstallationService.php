<?php
declare(strict_types=1);
namespace DevShark\Services\Configuration;
use DevShark\Utils\ApiException;
use DevShark\Utils\Validate;
final class InstallationService
{
    public static function lockPath(): string { return getenv('DEVSHARK_SETUP_LOCK_PATH') ?: DEVSHARK_ROOT . '/config/setup.completed'; }
    public static function install(array $data): void
    {
        $secretFile=DEVSHARK_ROOT . '/config/setup.local.php';
        $secret=is_file($secretFile) ? require $secretFile : [];
        $provided=$data['clave_instalacion'] ?? '';
        if (!is_string($provided) || !isset($secret['setup_key_hash']) || !hash_equals($secret['setup_key_hash'],hash('sha256',trim($provided)))) {
            throw new ApiException(403,'INVALID_SETUP_KEY','La clave de instalación no es correcta.');
        }
        if (is_file(self::lockPath())) { throw new ApiException(409,'SETUP_COMPLETED','La instalación ya está cerrada.'); }
        $host=Validate::text($data,'db_host',200); $database=Validate::text($data,'db_name',64);
        $username=Validate::text($data,'db_user',80); $dbPassword=$data['db_password'] ?? null;
        if (!preg_match('/^[A-Za-z0-9_.:-]+$/D',$host) || !preg_match('/^[A-Za-z0-9_]+$/D',$database) || !is_string($dbPassword) || ($dbPassword==='' && config('environment')!=='local')) {
            throw new ApiException(400,'DATABASE_CONFIGURATION','Revisa el servidor, el nombre de la base y su contraseña.');
        }
        $login=mb_strtolower(Validate::text($data,'admin_login',80));
        $name=Validate::text($data,'admin_name',180);
        $password=Validate::password($data,'admin_password');
        if (strlen($password)<12 || !is_string($data['admin_confirm'] ?? null) || !hash_equals($password,$data['admin_confirm'])) {
            throw new ApiException(400,'ADMIN_PASSWORD','La contraseña del administrador debe tener al menos 12 caracteres y coincidir en ambos campos.');
        }
        // El registro y la recuperación ya no dependen de un remitente de correo.
        $handle=fopen(DEVSHARK_ROOT . '/tmp/setup.install.lock','c');
        if (!$handle || !flock($handle,LOCK_EX)) { throw new ApiException(503,'SETUP_BUSY','Intenta la instalación de nuevo.'); }
        try {
            if (is_file(self::lockPath())) { throw new ApiException(409,'SETUP_COMPLETED','La instalación ya está cerrada.'); }
            $pdo=new \PDO('mysql:host=' . $host . ';port=3306;dbname=' . $database . ';charset=utf8mb4',$username,$dbPassword,[
                \PDO::ATTR_ERRMODE=>\PDO::ERRMODE_EXCEPTION,\PDO::ATTR_DEFAULT_FETCH_MODE=>\PDO::FETCH_ASSOC,\PDO::ATTR_EMULATE_PREPARES=>false,\PDO::ATTR_TIMEOUT=>8,
            ]);
            $pdo->exec("SET time_zone='+00:00'");
            $tables=$pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);
            if ($tables) {
                $required=['users','roles','motorcycles','institutional_roster','open_accesses','access_sessions','qr_credentials'];
                if (array_diff($required,$tables)) { throw new ApiException(409,'UNRECOGNIZED_SCHEMA','La base contiene tablas de otra estructura. Selecciona una base vacía de DevShark.'); }
                $columns=$pdo->query('SHOW COLUMNS FROM users')->fetchAll(\PDO::FETCH_COLUMN);
                if (!in_array('login_id',$columns,true)) { throw new ApiException(409,'UNRECOGNIZED_SCHEMA','La base utiliza una versión diferente del sistema.'); }
                $admins=(int)$pdo->query("SELECT COUNT(*) FROM users u JOIN roles r ON r.id=u.role_id WHERE r.code='SUPERADMINISTRADOR'")->fetchColumn();
                if ($admins>0) { throw new ApiException(409,'ADMIN_EXISTS','Ya existe un superadministrador. Configura la conexión e inicia sesión con su cuenta.'); }
                if (!in_array('schema_migrations',$tables,true)) {
                    if (in_array('must_change_password',$columns,true)) { throw new ApiException(409,'PARTIAL_MIGRATION','La migración está incompleta. Revisa la base antes de continuar.'); }
                    $pdo->exec(file_get_contents(DEVSHARK_ROOT . '/database/migrations/001_mobile_integration.sql'));
                }
            } else {
                $schema=file_get_contents(DEVSHARK_ROOT . '/database/schema.sql');
                $schema=preg_replace('/CREATE DATABASE IF NOT EXISTS devshark[^;]*;/','',$schema);
                $pdo->exec(str_replace('USE devshark;','',$schema));
                $pdo->exec(str_replace('USE devshark;','',file_get_contents(DEVSHARK_ROOT . '/database/seeds/catalogos.sql')));
                $pdo->exec(file_get_contents(DEVSHARK_ROOT . '/database/migrations/001_mobile_integration.sql'));
            }
            if (!in_array('schema_migrations',$pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN),true)) { throw new ApiException(409,'MIGRATION_REQUIRED','Revisa las migraciones de la base.'); }
            if (!$pdo->query("SELECT version FROM schema_migrations WHERE version='002_manual_owner_approval'")->fetchColumn()) {
                $pdo->exec(file_get_contents(DEVSHARK_ROOT . '/database/migrations/002_manual_owner_approval.sql'));
            }
            if (!getenv('DEVSHARK_APP_KEY') && !is_file(DEVSHARK_ROOT . '/config/security.local.php')) { self::writeConfig(DEVSHARK_ROOT . '/config/security.local.php',['app_key'=>bin2hex(random_bytes(32))]); }
            require DEVSHARK_ROOT . '/config/security.php';
            $config=['host'=>$host,'port'=>'3306','database'=>$database,'username'=>$username,'password'=>$dbPassword,'charset'=>'utf8mb4'];
            $configPath=getenv('DEVSHARK_DB_CONFIG_PATH') ?: DEVSHARK_ROOT . '/config/db.local.php';
            self::writeConfig($configPath,$config);

            $pdo->beginTransaction();
            try {
                $role=$pdo->query("SELECT id FROM roles WHERE code='SUPERADMINISTRADOR'")->fetchColumn();
                $type=$pdo->query("SELECT id FROM user_types WHERE code='STAFF'")->fetchColumn();
                $query=$pdo->prepare("INSERT INTO users (type_id,role_id,full_name,login_id,password_hash,status) VALUES (?,?,?,?,?,'ACTIVE')");
                $query->execute([$type,$role,$name,$login,password_hash($password,PASSWORD_DEFAULT)]);
                $id=(int)$pdo->lastInsertId();
                $query=$pdo->prepare("INSERT INTO audit_logs (actor_id,operation,object_ref,origin,result) VALUES (?,'INITIAL_SETUP',?,'WEB','SUCCESS')");
                $query->execute([$id,'users:' . $id]);
                $pdo->commit();
            } catch (\Throwable $error) { $pdo->rollBack(); throw $error; }
            file_put_contents(self::lockPath(),gmdate(DATE_ATOM),LOCK_EX);
        } finally { flock($handle,LOCK_UN); fclose($handle); }
    }
    private static function writeConfig(string $path,array $config): void
    {
        $temporary=$path . '.new-' . bin2hex(random_bytes(6));
        if (file_put_contents($temporary,"<?php\nreturn " . var_export($config,true) . ";\n",LOCK_EX)===false || !rename($temporary,$path)) {
            throw new ApiException(503,'CONFIG_NOT_WRITABLE','El servidor necesita permiso de escritura sobre la carpeta config para guardar la conexión.');
        }
        @chmod($path,0600);
    }
}
