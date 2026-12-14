<?php
declare(strict_types=1);
namespace DevShark\Services\Auth;
use DevShark\Services\Shared\Store;
use DevShark\Services\Evidence\EvidenceService;
use DevShark\Services\Notifications\PanelNotification;
use DevShark\Utils\ApiException;
use DevShark\Utils\Validate;
final class OwnerRegistration
{
    public static function register(array $data): array
    {
        RateLimiter::hit('owner-register',10);
        $email=Validate::email($data);
        $number=Validate::text($data,'boleta',50);
        $name=Validate::text($data,'nombre',180);
        $type=Validate::text(['tipoUsuario'=>$data['tipoUsuario'] ?? 'ESTUDIANTE'],'tipoUsuario',30);
        if (!in_array($type,['ESTUDIANTE','PROFESOR','TRABAJADOR'],true) || !preg_match('/^[A-Za-z0-9-]{1,50}$/D',$number)) {
            throw new ApiException(400,'INVALID_APPLICANT','Revisa tu tipo de usuario y tu boleta o número de empleado.');
        }
        $password=Validate::password($data);
        if (str_contains($password,$number)) { throw new ApiException(400,'WEAK_PASSWORD','La contraseña no debe contener tu boleta o número de empleado.'); }
        if (($data['avisoAceptado'] ?? '')!=='1') { throw new ApiException(400,'PRIVACY_REQUIRED','Debes aceptar el aviso de privacidad.'); }
        $files=[];
        try {
            $files['ine']=EvidenceService::upload('ine',true);
            $files['credencial']=EvidenceService::upload('credencial',true);
            $id=Store::transaction(static function () use ($email,$number,$name,$type,$password,$files): int {
                $typeId=Store::value('SELECT id FROM user_types WHERE code=?',[$type]);
                $login='owner:' . $typeId . ':' . $number;
                if (Store::row('SELECT id FROM users WHERE email=? OR login_id=?',[$email,$login])) {
                    throw new ApiException(409,'ACCOUNT_EXISTS','Ya existe una cuenta con ese correo o identificador. Inicia sesión o consulta a administración.');
                }
                $role=Store::value("SELECT id FROM roles WHERE code='PROPIETARIO'");
                Store::query("INSERT INTO users (type_id,role_id,full_name,login_id,institutional_id,email,password_hash,status,privacy_accepted_at,owner_review_status)
                    VALUES (?,?,?,?,?,?,?,'ACTIVE',UTC_TIMESTAMP(6),'PENDING')",[$typeId,$role,$name,$login,$number,$email,password_hash($password,PASSWORD_DEFAULT)]);
                $id=Store::id();
                EvidenceService::attach($files['ine'],'user_id',$id,'INE',$id);
                EvidenceService::attach($files['credencial'],'user_id',$id,'CREDENCIAL',$id);
                Store::audit($id,'OWNER_APPLICATION_SUBMITTED','users:' . $id);
                PanelNotification::admins('OWNER_PENDING_REVIEW',(string)$id);
                return $id;
            });
        } catch (\Throwable $error) { EvidenceService::cleanup($files); throw $error; }
        return ['userId'=>$id,'estadoCuenta'=>'EN_REVISION','aprobacionRequerida'=>true,'verificacionRequerida'=>false];
    }
    public static function emailFlowRemoved(): never
    {
        throw new ApiException(410,'EMAIL_FLOW_REMOVED','La verificación por correo fue reemplazada por revisión administrativa. Actualiza DevShark e inicia sesión; para recuperar tu contraseña consulta a administración.');
    }
}
