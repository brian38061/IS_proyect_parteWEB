<?php
declare(strict_types=1);
namespace DevShark\Services\Auth;
use DevShark\Services\Shared\Store;
use DevShark\Services\Configuration\Eligibility;
use DevShark\Utils\ApiException;
use DevShark\Utils\Validate;

final class OwnerApproval
{
    public static function requireApproved(array $user): void
    {
        if ($user['role']!=='PROPIETARIO') { return; }
        $review=$user['owner_review_status'] ?? 'PENDING';
        if ($review==='APPROVED') { return; }
        $rejected=$review==='REJECTED';
        throw new ApiException(403,$rejected ? 'ACCOUNT_REVIEW_REJECTED' : 'ACCOUNT_PENDING_REVIEW',
            $rejected ? 'Tu solicitud fue rechazada. Consulta el motivo con administración.' : 'Tu cuenta está en revisión. Administración debe aprobar tus documentos.',
            ['estadoCuenta'=>$rejected ? 'RECHAZADA' : 'EN_REVISION','motivoRevision'=>$user['owner_review_reason'] ?? '']);
    }
    public static function review(array $input,int $actor): void
    {
        $id=Validate::id($input,'id');
        $decision=Validate::text($input,'decision',16);
        if (!in_array($decision,['APPROVED','REJECTED'],true) || $id===$actor) { throw new ApiException(400,'INVALID_REVIEW','Selecciona una solicitud de propietario.'); }
        $reason=Validate::text($input,'motivo',500,$decision==='REJECTED');
        if ($decision==='APPROVED' && ($input['documentos_revisados'] ?? '')!=='1') {
            throw new ApiException(400,'REVIEW_CONFIRMATION_REQUIRED','Confirma que revisaste la INE y la credencial institucional.');
        }
        Store::transaction(static function () use ($id,$actor,$decision,$reason,$input): void {
            // Orden de bloqueo compatible con las altas/cargas del padrón.
            Store::row("SELECT id FROM academic_units WHERE code='ESCOM' FOR UPDATE");
            $user=Store::row('SELECT u.*,r.code AS role FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=? FOR UPDATE',[$id]);
            if (!$user || $user['role']!=='PROPIETARIO') { throw new ApiException(404,'OWNER_NOT_FOUND','No se encontró la solicitud de propietario.'); }
            $email=isset($input['correo']) ? Validate::email($input,'correo') : $user['email'];
            if (Store::row('SELECT id FROM users WHERE email=? AND id<>?',[$email,$id])) { throw new ApiException(409,'EMAIL_EXISTS','Ese correo pertenece a otra cuenta.'); }
            if ($decision==='APPROVED') {
                if ($user['status']!=='ACTIVE') { throw new ApiException(409,'ACCOUNT_INACTIVE','La cuenta debe estar activa para aprobar su solicitud.'); }
                $docs=(int)Store::value("SELECT COUNT(DISTINCT evidence_type) FROM evidence_files WHERE user_id=? AND evidence_type IN ('INE','CREDENCIAL')",[$id]);
                if ($docs!==2) { throw new ApiException(409,'IDENTITY_DOCUMENTS_MISSING','Faltan la INE o la credencial institucional.'); }
                if (!$user['institutional_id']) { throw new ApiException(409,'IDENTIFIER_MISSING','La solicitud no contiene boleta o número de empleado.'); }
                $period=Eligibility::period();
                $unit=Store::value("SELECT id FROM academic_units WHERE code='ESCOM'");
                Store::query('INSERT INTO institutional_roster (unit_id,type_id,period_id,institutional_id,full_name,institutional_email,eligible) VALUES (?,?,?,?,?,?,1)
                    ON DUPLICATE KEY UPDATE full_name=VALUES(full_name),institutional_email=VALUES(institutional_email),eligible=1',
                    [$unit,$user['type_id'],$period['id'],$user['institutional_id'],$user['full_name'],$email]);
                $roster=Store::value('SELECT id FROM institutional_roster WHERE unit_id=? AND type_id=? AND period_id=? AND institutional_id=?',[$unit,$user['type_id'],$period['id'],$user['institutional_id']]);
                Store::query('UPDATE users SET roster_id=? WHERE id=?',[$roster,$id]);
            }
            Store::query('UPDATE users SET email=?,owner_review_status=?,owner_review_reason=?,owner_reviewed_by=?,owner_reviewed_at=UTC_TIMESTAMP(6) WHERE id=?',[$email,$decision,$reason ?: null,$actor,$id]);
            Store::query('UPDATE email_verification_requests SET used_at=UTC_TIMESTAMP(6) WHERE user_id=? AND used_at IS NULL',[$id]);
            if ($decision==='REJECTED' || $email!==$user['email']) {
                Store::query('UPDATE auth_sessions SET revoked_at=UTC_TIMESTAMP(6) WHERE user_id=? AND revoked_at IS NULL',[$id]);
                Store::query("UPDATE qr_credentials SET status='REVOCADA',revoked_at=UTC_TIMESTAMP(6) WHERE user_id=? AND status='VIGENTE'",[$id]);
            }
            Store::audit($actor,'OWNER_REVIEW_' . $decision,'users:' . $id,['previous'=>$user['owner_review_status'],'reason'=>$reason,'emailCorrected'=>$email!==$user['email']]);
        });
    }
    public static function resetPassword(array $input,int $actor): void
    {
        $id=Validate::id($input,'id'); $password=Validate::password($input,'password_nueva');
        if (strlen($password)<12) { throw new ApiException(400,'WEAK_PASSWORD','La contraseña temporal debe tener al menos 12 caracteres.'); }
        Store::transaction(static function () use ($id,$password,$actor): void {
            $user=Store::row("SELECT u.id FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=? AND r.code='PROPIETARIO' FOR UPDATE",[$id]);
            if (!$user) { throw new ApiException(404,'OWNER_NOT_FOUND','La cuenta no existe.'); }
            Store::query('UPDATE users SET password_hash=?,must_change_password=1 WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$id]);
            Store::query('UPDATE auth_sessions SET revoked_at=UTC_TIMESTAMP(6) WHERE user_id=? AND revoked_at IS NULL',[$id]);
            Store::query('UPDATE email_verification_requests SET used_at=UTC_TIMESTAMP(6) WHERE user_id=? AND used_at IS NULL',[$id]);
            Store::audit($actor,'OWNER_PASSWORD_RESET','users:' . $id);
        });
    }
}
