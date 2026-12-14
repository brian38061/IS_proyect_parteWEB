<?php
declare(strict_types=1);
namespace DevShark\Services\QR;
use DevShark\Services\Shared\Store;
use DevShark\Services\Configuration\Eligibility;
use DevShark\Utils\ApiException;
final class QrService
{
    private static function token(array $row): string
    {
        $security = require DEVSHARK_ROOT . '/config/security.php';
        $hash = hash_hmac('sha256','qr:' . $row['id'] . ':' . $row['user_id'] . ':' . $row['period_id'],$security['app_key'],true);
        return 'DS1.' . $row['id'] . '.' . rtrim(strtr(base64_encode($hash),'+/','-_'),'=');
    }
    public static function current(array $user): array
    {
        return Store::transaction(static function () use ($user): array {
            $owner = Store::row('SELECT * FROM users WHERE id=? FOR UPDATE',[$user['id']]);
            if ($owner['status'] !== 'ACTIVE') { throw new ApiException(403,'ACCOUNT_INACTIVE','La cuenta no está activa.'); }
            $roster = Eligibility::requireUser((int)$user['id']);
            $plates = array_column(Store::rows("SELECT m.plate FROM motorcycles m JOIN user_motorcycles um ON um.motorcycle_id=m.id WHERE um.user_id=? AND um.active=1 AND m.status='APPROVED'",[$user['id']]),'plate');
            if (!$plates) { throw new ApiException(409,'NO_APPROVED_MOTORCYCLE','Aún no tienes motocicletas aprobadas.'); }
            $row = Store::row("SELECT q.* FROM current_qr c JOIN qr_credentials q ON q.id=c.qr_id WHERE c.user_id=? AND q.period_id=? AND q.status='VIGENTE' AND q.expires_at>UTC_TIMESTAMP(6)",[$user['id'],$roster['period_id']]);
            if (!$row) {
                $period = Store::row('SELECT * FROM academic_periods WHERE id=?',[$roster['period_id']]);
                $end = (new \DateTimeImmutable($period['ends_on'] . ' 23:59:59',new \DateTimeZone(config('timezone'))))->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
                Store::query("UPDATE qr_credentials SET status='REVOCADA',revoked_at=UTC_TIMESTAMP(6) WHERE user_id=? AND status='VIGENTE'",[$user['id']]);
                Store::query("INSERT INTO qr_credentials (user_id,period_id,identifier_hash,status,expires_at) VALUES (?,?,?,'VIGENTE',?)",[$user['id'],$roster['period_id'],random_bytes(32),$end]);
                $id=Store::id(); $row=['id'=>$id,'user_id'=>$user['id'],'period_id'=>$roster['period_id'],'expires_at'=>$end];
                Store::query('UPDATE qr_credentials SET identifier_hash=? WHERE id=?',[hash('sha256',self::token($row),true),$id]);
                Store::query('INSERT INTO current_qr (user_id,qr_id) VALUES (?,?) ON DUPLICATE KEY UPDATE qr_id=VALUES(qr_id)',[$user['id'],$id]);
                Store::audit((int)$user['id'],'QR_ISSUED','qr_credentials:' . $id,['periodId'=>(int)$roster['period_id']]);
            }
            $token=self::token($row);
            $expiry=new \DateTimeImmutable($row['expires_at'],new \DateTimeZone('UTC'));
            return ['token'=>$token,'expiraEn'=>$expiry->format(DATE_ATOM),'segundosVigencia'=>max(0,$expiry->getTimestamp()-time()),'nombre'=>$user['full_name'],'correo'=>$user['email'],'placas'=>$plates];
        });
    }
    public static function validate(string $token): array
    {
        if (!preg_match('/^DS1\.([1-9][0-9]*)\.[A-Za-z0-9_-]{43}$/D',$token,$match)) { throw new ApiException(422,'INVALID_QR','El código QR no es válido.'); }
        $row = Store::row("SELECT q.*,u.full_name,u.email,u.status AS user_status FROM qr_credentials q JOIN current_qr c ON c.qr_id=q.id AND c.user_id=q.user_id JOIN users u ON u.id=q.user_id JOIN academic_periods p ON p.id=q.period_id
            WHERE q.id=? AND q.status='VIGENTE' AND q.expires_at>UTC_TIMESTAMP(6) AND p.status='VIGENTE' AND p.starts_on<=? AND p.ends_on>=?",[$match[1],date('Y-m-d'),date('Y-m-d')]);
        if (!$row || !hash_equals($row['identifier_hash'],hash('sha256',$token,true)) || $row['user_status'] !== 'ACTIVE') { throw new ApiException(422,'INVALID_QR','El QR venció, fue revocado o la cuenta no está activa.'); }
        Eligibility::requireUser((int)$row['user_id']);
        return $row;
    }
}
