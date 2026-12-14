<?php
declare(strict_types=1);
namespace DevShark\Services\Configuration;
use DevShark\Services\Shared\Store;
use DevShark\Services\Notifications\PanelNotification;
use DevShark\Utils\ApiException;
use DevShark\Utils\Validate;
final class AdminService
{
    public static function createGuard(array $data,int $actor): void
    {
        $name=Validate::text($data,'nombre'); $login=mb_strtolower(Validate::text($data,'identificador',80));
        $password=Validate::password($data);
        if (strlen($password)<12) { throw new ApiException(400,'WEAK_PASSWORD','La contraseña temporal debe tener al menos 12 caracteres.'); }
        Store::transaction(static function () use ($name,$login,$password,$actor): void {
            $role=Store::value("SELECT id FROM roles WHERE code='GUARDIA'");
            $type=Store::value("SELECT id FROM user_types WHERE code='STAFF'");
            Store::query("INSERT INTO users (role_id,type_id,full_name,login_id,password_hash,status,must_change_password) VALUES (?,?,?,?,?,'ACTIVE',1)",[$role,$type,$name,$login,password_hash($password,PASSWORD_DEFAULT)]);
            Store::audit($actor,'GUARD_CREATED','users:' . Store::id());
        });
    }
    public static function period(array $data,int $actor): void
    {
        $name=Validate::text($data,'nombre',60);
        $from=Validate::text($data,'inicio',10); $to=Validate::text($data,'fin',10);
        foreach ([$from,$to] as $date) {
            $parsed=\DateTimeImmutable::createFromFormat('!Y-m-d',$date);
            if (!$parsed || $parsed->format('Y-m-d')!==$date) { throw new ApiException(400,'INVALID_DATE','Escribe fechas válidas.'); }
        }
        if ($from>$to) { throw new ApiException(400,'INVALID_DATES','El fin debe ser posterior al inicio.'); }
        $state=($data['activar'] ?? '')==='1' ? 'VIGENTE' : 'PREPARADO';
        Store::transaction(static function () use ($name,$from,$to,$state,$actor): void {
            Store::row("SELECT id FROM academic_units WHERE code='ESCOM' FOR UPDATE");
            if (Store::row('SELECT id FROM academic_periods WHERE starts_on<=? AND ends_on>=?',[$to,$from])) { throw new ApiException(409,'PERIOD_OVERLAP','Las fechas se superponen con otro periodo.'); }
            if ($state==='VIGENTE' && Store::row("SELECT id FROM academic_periods WHERE status='VIGENTE'")) { throw new ApiException(409,'ACTIVE_PERIOD_EXISTS','Cierra el periodo vigente antes de activar otro.'); }
            Store::query('INSERT INTO academic_periods (name,starts_on,ends_on,status) VALUES (?,?,?,?)',[$name,$from,$to,$state]);
            Store::audit($actor,'PERIOD_CREATED','academic_periods:' . Store::id());
        });
    }
    public static function periodState(array $data,int $actor): void
    {
        $id=Validate::id($data,'id'); $state=Validate::text($data,'estado',16);
        if (!in_array($state,['VIGENTE','CERRADO'],true)) { throw new ApiException(400,'INVALID_STATE','Estado no válido.'); }
        Store::transaction(static function () use ($id,$state,$actor): void {
            Store::row("SELECT id FROM academic_units WHERE code='ESCOM' FOR UPDATE");
            $row=Store::row('SELECT * FROM academic_periods WHERE id=? FOR UPDATE',[$id]);
            if (!$row) { throw new ApiException(404,'NOT_FOUND','No se encontró el periodo.'); }
            if ($state==='VIGENTE' && Store::row("SELECT id FROM academic_periods WHERE status='VIGENTE' AND id<>?",[$id])) { throw new ApiException(409,'ACTIVE_PERIOD_EXISTS','Ya existe otro periodo vigente.'); }
            Store::query('UPDATE academic_periods SET status=? WHERE id=?',[$state,$id]);
            if ($state==='CERRADO') { Store::query("UPDATE qr_credentials SET status='VENCIDA' WHERE period_id=? AND status='VIGENTE'",[$id]); }
            Store::audit($actor,'PERIOD_' . $state,'academic_periods:' . $id);
        });
    }
    public static function rosterRow(array $data): array
    {
        $unit=Validate::text($data,'unidad',30);
        $type=Validate::text($data,'tipo_usuario',30);
        $number=Validate::text($data,'identificador',50);
        $name=Validate::text($data,'nombre_completo',180);
        $email=mb_strtolower(Validate::text($data,'correo_institucional',254,false));
        $periodName=Validate::text($data,'periodo',60);
        $eligible=mb_strtolower(Validate::text($data,'vigente',6));
        $unitId=Store::value("SELECT id FROM academic_units WHERE code=? AND code='ESCOM'",[$unit]);
        $typeId=Store::value("SELECT id FROM user_types WHERE code=? AND code IN ('ESTUDIANTE','PROFESOR','TRABAJADOR')",[$type]);
        $periodId=Store::value('SELECT id FROM academic_periods WHERE name=?',[$periodName]);
        if (!$unitId || !$typeId || !$periodId || !in_array($eligible,['1','0','true','false','si','sí','no'],true)) { throw new ApiException(400,'INVALID_ROSTER','Revisa unidad, tipo de usuario, periodo y vigencia del padrón.'); }
        if (($type!=='TRABAJADOR' || $email!=='') && !filter_var($email,FILTER_VALIDATE_EMAIL)) { throw new ApiException(400,'INVALID_EMAIL','El correo institucional no es válido.'); }
        return [(int)$unitId,(int)$typeId,(int)$periodId,$number,$name,$email ?: null,in_array($eligible,['1','true','si','sí'],true) ? 1 : 0];
    }
    public static function previewCsv(): array
    {
        $file=$_FILES['padron'] ?? [];
        if (($file['error'] ?? 4)!==UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '') || ($file['size'] ?? 0)>1024*1024) { throw new ApiException(400,'INVALID_CSV','Adjunta un CSV UTF-8 de hasta 1 MB.'); }
        $contents=file_get_contents($file['tmp_name']);
        if (str_contains($contents,"\0") || !mb_check_encoding($contents,'UTF-8')) { throw new ApiException(400,'INVALID_ENCODING','Guarda el archivo como CSV UTF-8.'); }
        $handle=fopen($file['tmp_name'],'rb');
        try {
            $header=fgetcsv($handle,0,',','"','');
            $header[0]=preg_replace('/^\xEF\xBB\xBF/','',$header[0] ?? '');
            $expected=['unidad','tipo_usuario','identificador','nombre_completo','correo_institucional','periodo','vigente'];
            if ($header!==$expected) { throw new ApiException(400,'CSV_HEADERS','Utiliza las cabeceras de la plantilla del padrón.'); }
            $rows=[]; $seen=[];
            while (($line=fgetcsv($handle,0,',','"',''))!==false) {
                if ($line===[null]) { continue; }
                if (count($rows)>=500 || count($line)!==7) { throw new ApiException(400,'CSV_FORMAT','El CSV debe tener siete columnas y un máximo de 500 filas.'); }
                $row=self::rosterRow(array_combine($expected,$line));
                $identity=implode(':',array_slice($row,0,4));
                if (isset($seen[$identity])) { throw new ApiException(409,'CSV_DUPLICATE','El CSV repite un registro del mismo periodo.'); }
                $seen[$identity]=true; $rows[]=$row;
            }
            if (!$rows) { throw new ApiException(400,'CSV_EMPTY','El archivo no contiene registros.'); }
            return $rows;
        } finally { fclose($handle); }
    }
    public static function saveRoster(array $rows,int $actor): void
    {
        Store::transaction(static function () use ($rows,$actor): void {
            Store::row("SELECT id FROM academic_units WHERE code='ESCOM' FOR UPDATE");
            foreach ($rows as $row) {
                Store::query('INSERT INTO institutional_roster (unit_id,type_id,period_id,institutional_id,full_name,institutional_email,eligible)
                    VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE full_name=VALUES(full_name),institutional_email=VALUES(institutional_email),eligible=VALUES(eligible)',$row);
            }
            Store::audit($actor,'ROSTER_IMPORTED','institutional_roster',['rows'=>count($rows)]);
        });
    }
    public static function motorcycleState(array $data,int $actor): void
    {
        $id=Validate::id($data,'id'); $state=Validate::text($data,'estado',20);
        $reason=Validate::text($data,'motivo',500,$state!=='APPROVED');
        if (!in_array($state,['APPROVED','REJECTED','SUSPENDED','INACTIVE'],true)) { throw new ApiException(400,'INVALID_STATE','Selecciona un estado válido.'); }
        Store::transaction(static function () use ($id,$state,$reason,$actor): void {
            $association=Store::row('SELECT * FROM user_motorcycles WHERE motorcycle_id=? AND active=1',[$id]);
            if (!$association) { throw new ApiException(404,'NOT_FOUND','La moto no tiene una asociación activa.'); }
            $owner=Store::row('SELECT * FROM users WHERE id=? FOR UPDATE',[$association['user_id']]);
            $moto=Store::row('SELECT * FROM motorcycles WHERE id=? FOR UPDATE',[$id]);
            $currentAssociation=Store::row('SELECT * FROM user_motorcycles WHERE id=? AND active=1 FOR UPDATE',[$association['id']]);
            if (!$currentAssociation) { throw new ApiException(409,'ASSOCIATION_CHANGED','La relación con el propietario cambió.'); }
            if (in_array($state,['INACTIVE','REJECTED'],true) && Store::row('SELECT * FROM open_accesses WHERE motorcycle_id=? FOR UPDATE',[$id])) { throw new ApiException(409,'MOTORCYCLE_INSIDE','Primero debe cerrarse la estancia de la motocicleta.'); }
            if (in_array($state,['APPROVED','SUSPENDED'],true)) {
                $count=Store::value("SELECT COUNT(*) FROM user_motorcycles um JOIN motorcycles m ON m.id=um.motorcycle_id WHERE um.user_id=? AND um.active=1 AND m.id<>? AND m.status IN ('PENDING','APPROVED','SUSPENDED')",[$owner['id'],$id]);
                if ((int)$count>=2) { throw new ApiException(409,'MOTORCYCLE_LIMIT','La reactivación excede el cupo de dos motocicletas.'); }
            }
            if ($state==='APPROVED') {
                if ($owner['status']!=='ACTIVE') { throw new ApiException(409,'OWNER_INACTIVE','El propietario no tiene una cuenta activa.'); }
                Eligibility::requireUser((int)$owner['id']);
                $documents=Store::value("SELECT COUNT(DISTINCT evidence_type) FROM evidence_files WHERE motorcycle_id=? AND evidence_type IN ('MOTO','PLACA','CIRCULACION')",[$id]);
                if ((int)$documents!==3) { throw new ApiException(409,'DOCUMENTS_MISSING','Faltan la fotografía de moto, placa o tarjeta de circulación.'); }
            }
            Store::query('UPDATE motorcycles SET status=?,status_reason=? WHERE id=?',[$state,$reason ?: null,$id]);
            if ($state==='INACTIVE') { Store::query('UPDATE user_motorcycles SET active=0,ended_at=UTC_TIMESTAMP(6) WHERE id=?',[$association['id']]); }
            Store::audit($actor,'MOTORCYCLE_' . $state,'motorcycles:' . $id,['previous'=>$moto['status'],'reason'=>$reason]);
            PanelNotification::admins('MOTORCYCLE_' . $state,$id . ':' . bin2hex(random_bytes(4)));
        });
    }
    public static function userState(array $data,int $actor): void
    {
        $id=Validate::id($data,'id'); $state=Validate::text($data,'estado',20); $reason=Validate::text($data,'motivo',500);
        if ($id===$actor || !in_array($state,['ACTIVE','SUSPENDED','REJECTED','INACTIVE'],true)) { throw new ApiException(400,'INVALID_STATE','Revisa el estado. Tu propia cuenta no se puede modificar desde aquí.'); }
        Store::transaction(static function () use ($id,$state,$reason,$actor): void {
            $row=Store::row('SELECT * FROM users WHERE id=? FOR UPDATE',[$id]);
            if (!$row) { throw new ApiException(404,'NOT_FOUND','La cuenta no existe.'); }
            if ($state==='INACTIVE' && Store::row('SELECT o.motorcycle_id FROM open_accesses o JOIN access_sessions s ON s.id=o.session_id JOIN user_motorcycles um ON um.id=s.association_id WHERE um.user_id=?',[$id])) { throw new ApiException(409,'OPEN_ACCESS','La cuenta tiene una motocicleta dentro de las instalaciones.'); }
            Store::query('UPDATE users SET status=? WHERE id=?',[$state,$id]);
            if ($state!=='ACTIVE') {
                Store::query('UPDATE auth_sessions SET revoked_at=UTC_TIMESTAMP(6) WHERE user_id=? AND revoked_at IS NULL',[$id]);
                Store::query("UPDATE qr_credentials SET status='REVOCADA',revoked_at=UTC_TIMESTAMP(6) WHERE user_id=? AND status='VIGENTE'",[$id]);
            }
            Store::audit($actor,'USER_' . $state,'users:' . $id,['previous'=>$row['status'],'reason'=>$reason]);
        });
    }
    public static function resolveIncident(array $data,int $actor): void
    {
        $id=Validate::id($data,'id'); $resolution=Validate::text($data,'resolucion',5000);
        Store::transaction(static function () use ($id,$resolution,$actor): void {
            $row=Store::row('SELECT * FROM incidents WHERE id=? FOR UPDATE',[$id]);
            if (!$row) { throw new ApiException(404,'NOT_FOUND','La incidencia no existe.'); }
            Store::query("UPDATE incidents SET status='RESOLVED',resolved_by=?,resolved_at=UTC_TIMESTAMP(6),resolution=? WHERE id=?",[$actor,$resolution,$id]);
            Store::audit($actor,'INCIDENT_RESOLVED','incidents:' . $id);
        });
    }
}
