<?php
declare(strict_types=1);
namespace DevShark\Services\Access;
use DevShark\Services\Shared\Store;
use DevShark\Services\QR\QrService;
use DevShark\Services\Evidence\EvidenceService;
use DevShark\Services\Notifications\PanelNotification;
use DevShark\Utils\ApiException;
use DevShark\Utils\Validate;
final class AccessService
{
    public static function point(string $name): array
    {
        $aliases=['Caseta Eje Central'=>1,'Eje Central'=>1,'Caseta Wilfrido Massieu'=>2,'Avenida Wilfrido Massieu'=>2,'Av. Wilfrido Massieu'=>2];
        $id=$aliases[$name] ?? null;
        $point=$id ? Store::row("SELECT p.* FROM access_points p JOIN academic_units a ON a.id=p.unit_id WHERE p.id=? AND p.active=1 AND a.code='ESCOM'",[$id]) : null;
        if (!$point) { throw new ApiException(400,'INVALID_CHECKPOINT','Selecciona una caseta habilitada.'); }
        return $point;
    }
    public static function scan(array $guard, array $data): array
    {
        $token=Validate::text($data,'token',140);
        $point=self::point(Validate::text($data,'caseta',100));
        $qr=QrService::validate($token);
        return Store::transaction(static function () use ($guard,$token,$qr,$point): array {
            self::lockActive((int)$guard['id']);
            self::lockActive((int)$qr['user_id']);
            $qr=QrService::validate($token);
            $motos=Store::rows("SELECT m.*,um.id AS association_id FROM motorcycles m JOIN user_motorcycles um ON um.motorcycle_id=m.id WHERE um.user_id=? AND um.active=1 AND m.status='APPROVED' ORDER BY m.id FOR UPDATE",[$qr['user_id']]);
            if (!$motos) { throw new ApiException(409,'NO_APPROVED_MOTORCYCLE','El propietario no tiene motocicletas autorizadas.'); }
            $result=[];
            foreach ($motos as $moto) {
                $open=Store::row('SELECT * FROM open_accesses WHERE motorcycle_id=? FOR UPDATE',[$moto['id']]);
                $action=$open ? 'EXIT' : 'ENTRY';
                if (($action === 'ENTRY' && !$point['allow_entry']) || ($action === 'EXIT' && !$point['allow_exit'])) { continue; }
                $scan=rtrim(strtr(base64_encode(random_bytes(32)),'+/','-_'),'=');
                Store::query("INSERT INTO access_scans (scan_token_hash,guard_id,point_id,qr_id,association_id,expected_action,expected_session_id,expires_at,status)
                    VALUES (?,?,?,?,?,?,?,DATE_ADD(UTC_TIMESTAMP(6),INTERVAL 120 SECOND),'SELECTED')",
                    [hash('sha256',$scan,true),$guard['id'],$point['id'],$qr['id'],$moto['association_id'],$action,$open['session_id'] ?? null]);
                $result[]=['id'=>(int)$moto['id'],'placa'=>$moto['plate'],'marca'=>$moto['brand'],'modelo'=>$moto['model'],'color'=>$moto['color'],'tipo'=>$action === 'ENTRY' ? 'ENTRADA' : 'SALIDA','scanId'=>$scan];
            }
            if (!$result) { throw new ApiException(409,'CHECKPOINT_RESTRICTED','La caseta no permite el movimiento solicitado.'); }
            $types=array_unique(array_column($result,'tipo'));
            return ['tipo'=>count($types) === 1 ? reset($types) : 'SELECCIONAR','nombre'=>$qr['full_name'],'correo'=>$qr['email'],'motos'=>$result];
        });
    }
    private static function lockActive(int $id): void
    {
        $user=Store::row('SELECT id,status FROM users WHERE id=? FOR UPDATE',[$id]);
        if (!$user || $user['status'] !== 'ACTIVE') { throw new ApiException(403,'ACCOUNT_INACTIVE','La cuenta no está activa.'); }
    }
    public static function confirm(array $guard, array $data): array
    {
        $scanToken=Validate::text($data,'scanId',100);
        $motoId=Validate::id($data,'motoId');
        $point=self::point(Validate::text($data,'caseta',100));
        $key=$_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? '';
        if (!is_string($key) || !preg_match('/^[A-Za-z0-9_-]{20,80}$/D',$key)) { throw new ApiException(400,'IDEMPOTENCY_KEY_REQUIRED','Falta la clave de confirmación. Vuelve a escanear el QR.'); }
        $scan=Store::row('SELECT s.*,um.motorcycle_id,um.user_id FROM access_scans s JOIN user_motorcycles um ON um.id=s.association_id WHERE s.scan_token_hash=? AND s.guard_id=?',
            [hash('sha256',$scanToken,true),$guard['id']]);
        if (!$scan || (int)$scan['motorcycle_id'] !== $motoId || (int)$scan['point_id'] !== (int)$point['id']) { throw new ApiException(409,'INVALID_SCAN','La verificación no corresponde a este movimiento. Escanea de nuevo.'); }
        $files=[]; $attached=false;
        try {
            if ($scan['expected_action'] === 'ENTRY') {
                $files['fotoMoto']=EvidenceService::upload('fotoMoto');
                $files['fotoPlaca']=EvidenceService::upload('fotoPlaca');
            }
            $fingerprint=['scan'=>$scanToken,'moto'=>$motoId,'point'=>(int)$point['id'],'files'=>array_map(static fn($file)=>bin2hex($file['hash']),$files)];
            $requestHash=hash('sha256',json_encode($fingerprint,JSON_THROW_ON_ERROR),true);
            $result=Store::transaction(static function () use ($guard,$scan,$motoId,$point,$key,$requestHash,$files,&$attached): array {
                self::lockActive((int)$guard['id']);
                self::lockActive((int)$scan['user_id']);
                $previous=Store::row("SELECT * FROM idempotency_keys WHERE actor_id=? AND operation='ACCESS_CONFIRM' AND request_key=? FOR UPDATE",[$guard['id'],$key]);
                if ($previous) {
                    if (!hash_equals($previous['request_hash'],$requestHash)) { throw new ApiException(409,'IDEMPOTENCY_CONFLICT','Esa confirmación se utilizó con otros datos.'); }
                    return json_decode($previous['result_payload'],true,512,JSON_THROW_ON_ERROR);
                }
                $ticket=Store::row("SELECT *,expires_at>UTC_TIMESTAMP(6) AS valid_time FROM access_scans WHERE id=? FOR UPDATE",[$scan['id']]);
                if ($ticket['status'] !== 'SELECTED' || !$ticket['valid_time']) { throw new ApiException(409,'SCAN_EXPIRED','La verificación venció o ya se utilizó. Escanea de nuevo.'); }
                $qr=Store::row("SELECT q.* FROM qr_credentials q JOIN current_qr c ON c.qr_id=q.id JOIN academic_periods p ON p.id=q.period_id WHERE q.id=? AND q.status='VIGENTE' AND q.expires_at>UTC_TIMESTAMP(6) AND p.status='VIGENTE' AND p.starts_on<=? AND p.ends_on>=?",[$ticket['qr_id'],date('Y-m-d'),date('Y-m-d')]);
                if (!$qr) { throw new ApiException(409,'QR_EXPIRED','La credencial dejó de estar vigente.'); }
                \DevShark\Services\Configuration\Eligibility::requireUser((int)$scan['user_id']);
                $moto=Store::row('SELECT m.*,um.active,um.user_id FROM motorcycles m JOIN user_motorcycles um ON um.motorcycle_id=m.id WHERE um.id=? AND m.id=? FOR UPDATE',[$ticket['association_id'],$motoId]);
                if (!$moto || !$moto['active'] || $moto['status'] !== 'APPROVED') { throw new ApiException(403,'MOTORCYCLE_NOT_AUTHORIZED','La moto ya no tiene autorización de acceso.'); }
                $open=Store::row('SELECT * FROM open_accesses WHERE motorcycle_id=? FOR UPDATE',[$motoId]);
                if ($ticket['expected_action'] === 'ENTRY') {
                    if ($open || !$point['allow_entry']) { throw new ApiException(409,'ACCESS_STATE_CHANGED','El estado cambió. Escanea nuevamente; no se registró otra entrada.'); }
                    Store::query('INSERT INTO access_sessions (association_id,motorcycle_id,entry_qr_id,entry_point_id,entry_guard_id) VALUES (?,?,?,?,?)',
                        [$ticket['association_id'],$motoId,$ticket['qr_id'],$point['id'],$guard['id']]);
                    $sessionId=Store::id();
                    Store::query('INSERT INTO open_accesses (motorcycle_id,session_id) VALUES (?,?)',[$motoId,$sessionId]);
                    foreach (['fotoMoto'=>'MOTO','fotoPlaca'=>'PLACA'] as $field=>$type) { EvidenceService::attach($files[$field],'session_id',$sessionId,$type,(int)$guard['id']); }
                    $movement='ENTRADA'; $dateColumn='entered_at';
                } else {
                    if (!$open || (int)$open['session_id'] !== (int)$ticket['expected_session_id'] || !$point['allow_exit']) { throw new ApiException(409,'ACCESS_STATE_CHANGED','La estancia cambió. Escanea de nuevo; no se registró una salida.'); }
                    $sessionId=(int)$open['session_id'];
                    Store::query("UPDATE access_sessions SET exit_qr_id=?,exit_point_id=?,exit_guard_id=?,exited_at=UTC_TIMESTAMP(6),status='CLOSED' WHERE id=? AND status='OPEN'",
                        [$ticket['qr_id'],$point['id'],$guard['id'],$sessionId]);
                    Store::query('DELETE FROM open_accesses WHERE motorcycle_id=? AND session_id=?',[$motoId,$sessionId]);
                    $movement='SALIDA'; $dateColumn='exited_at';
                }
                Store::query("UPDATE access_scans SET status='CONSUMED',consumed_at=UTC_TIMESTAMP(6) WHERE id=?",[$ticket['id']]);
                Store::query("UPDATE access_scans SET status='EXPIRED' WHERE association_id=? AND id<>? AND status='SELECTED'",[$ticket['association_id'],$ticket['id']]);
                $session=Store::row('SELECT s.*,u.full_name,u.email FROM access_sessions s JOIN user_motorcycles um ON um.id=s.association_id JOIN users u ON u.id=um.user_id WHERE s.id=?',[$sessionId]);
                $payload=['tipo'=>$movement,'caseta'=>(int)$point['id'] === 1 ? 'Caseta Eje Central' : 'Caseta Wilfrido Massieu',
                    'fechaHora'=>(new \DateTimeImmutable($session[$dateColumn],new \DateTimeZone('UTC')))->format(DATE_ATOM),
                    'nombre'=>$session['full_name'],'correo'=>$session['email'],'placa'=>$moto['plate'],'marca'=>$moto['brand'],'modelo'=>$moto['model'],'color'=>$moto['color']];
                Store::query("INSERT INTO idempotency_keys (actor_id,request_key,operation,request_hash,session_id,result_code,result_payload) VALUES (?,?,'ACCESS_CONFIRM',?,?,?,?)",
                    [$guard['id'],$key,$requestHash,$sessionId,$movement,json_encode($payload,JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]);
                Store::audit((int)$guard['id'],'ACCESS_' . $movement,'access_sessions:' . $sessionId,['pointId'=>(int)$point['id'],'motorcycleId'=>$motoId]);
                PanelNotification::admins('ACCESS_' . $movement,$sessionId . ':' . $ticket['id']);
                $attached=true;
                return $payload;
            });
            if (!$attached) { EvidenceService::cleanup($files); }
            return $result;
        } catch (\Throwable $error) { EvidenceService::cleanup($files); throw $error; }
    }
    public static function summary(string $caseta): array
    {
        $point=self::point($caseta);
        $start=(new \DateTimeImmutable('today'))->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $end=(new \DateTimeImmutable('tomorrow'))->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        return ['entradas'=>(int)Store::value('SELECT COUNT(*) FROM access_sessions WHERE entry_point_id=? AND entered_at>=? AND entered_at<?',[$point['id'],$start,$end]),
            'salidas'=>(int)Store::value('SELECT COUNT(*) FROM access_sessions WHERE exit_point_id=? AND exited_at>=? AND exited_at<?',[$point['id'],$start,$end])];
    }
}
