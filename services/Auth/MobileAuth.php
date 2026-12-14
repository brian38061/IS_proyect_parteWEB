<?php
declare(strict_types=1);
namespace DevShark\Services\Auth;
use DevShark\Services\Shared\Store;
use DevShark\Utils\ApiException;
use DevShark\Utils\Validate;
final class MobileAuth
{
    public static function bearer(): string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (!preg_match('/^Bearer ([A-Za-z0-9_-]{43})$/D', $header, $match)) {
            throw new ApiException(401,'UNAUTHENTICATED','La sesión no es válida. Inicia sesión de nuevo.');
        }
        return $match[1];
    }
    public static function user(?string $requiredRole = null): array
    {
        $user = Store::row('SELECT u.*,r.code AS role,s.id AS session_id FROM auth_sessions s JOIN users u ON u.id=s.user_id JOIN roles r ON r.id=u.role_id WHERE s.token_hash=? AND s.channel=? AND s.revoked_at IS NULL AND s.expires_at>UTC_TIMESTAMP(6)',[hash('sha256',self::bearer(),true),'ANDROID']);
        if (!$user || $user['status'] !== 'ACTIVE') { throw new ApiException(401,'SESSION_EXPIRED','La sesión venció o fue revocada.'); }
        if ($requiredRole && $user['role'] !== $requiredRole) { throw new ApiException(403,'FORBIDDEN_ROLE','Tu cuenta no tiene acceso a esta operación.'); }
        OwnerApproval::requireApproved($user);
        $route = trim((string)($_GET['route'] ?? ''),'/');
        if ((int)$user['must_change_password'] && !in_array($route,['auth/change-password','auth/logout','auth/session'],true)) {
            throw new ApiException(403,'PASSWORD_CHANGE_REQUIRED','Primero cambia tu contraseña temporal.');
        }
        return $user;
    }
    public static function issue(array $user): string
    {
        $token = rtrim(strtr(base64_encode(random_bytes(32)),'+/','-_'),'=');
        $hours = $user['role'] === 'GUARDIA' ? 12 : 720;
        Store::query('INSERT INTO auth_sessions (user_id,channel,token_hash,expires_at) VALUES (?,?,?,DATE_ADD(UTC_TIMESTAMP(6),INTERVAL ' . $hours . ' HOUR))',[$user['id'],'ANDROID',hash('sha256',$token,true)]);
        return $token;
    }
    public static function login(array $input, bool $guard): array
    {
        RateLimiter::hit($guard ? 'guard-login' : 'owner-login');
        $identifier = mb_strtolower(Validate::text($input,$guard ? 'numEmpleado' : 'correo',254));
        $password = $input['password'] ?? '';
        $role = $guard ? 'GUARDIA' : 'PROPIETARIO';
        $user = Store::row('SELECT u.*,r.code AS role FROM users u JOIN roles r ON r.id=u.role_id WHERE r.code=? AND ' . ($guard ? 'u.login_id=?' : 'u.email=?') . ' LIMIT 1',[$role,$identifier]);
        if (!$user || !is_string($password) || !password_verify($password,$user['password_hash'])) { throw new ApiException(401,'INVALID_CREDENTIALS','Los datos de acceso no son correctos.'); }
        if ($user['status'] !== 'ACTIVE') { throw new ApiException(403,'ACCOUNT_INACTIVE','La cuenta no está activa.',['estadoCuenta'=>$user['status']]); }
        OwnerApproval::requireApproved($user);
        return Store::transaction(static function () use ($user,$guard): array {
            $token = self::issue($user);
            Store::audit((int)$user['id'],'MOBILE_LOGIN','users:' . $user['id']);
            return $guard ? ['token'=>$token,'nombre'=>$user['full_name'],'changePassword'=>(bool)$user['must_change_password']]
                : ['token'=>$token,'nombre'=>$user['full_name'],'estadoMoto'=>\DevShark\Services\Motorcycles\MotorcycleService::summary((int)$user['id'])];
        });
    }
    public static function sessionPayload(array $user): array
    {
        $role=$user['role'];
        if (!in_array($role,['GUARDIA','PROPIETARIO'],true)) {
            throw new ApiException(403,'WEB_ACCOUNT','Esta cuenta utiliza el portal de administración web.');
        }
        return [
            'userId'=>(int)$user['id'],'role'=>$role,'nombre'=>$user['full_name'],
            'correo'=>$user['email'] ?? '', 'loginId'=>$user['login_id'],
            'changePassword'=>(bool)$user['must_change_password'],'estadoCuenta'=>'APROBADA',
            'estadoMoto'=>$role==='PROPIETARIO' ? \DevShark\Services\Motorcycles\MotorcycleService::summary((int)$user['id']) : 'SIN_MOTO',
        ];
    }
    public static function unifiedLogin(array $input): array
    {
        RateLimiter::hit('mobile-login');
        // Los nombres anteriores se aceptan para actualizar clientes ya instalados.
        $identifier=mb_strtolower(Validate::text(['login'=>$input['login'] ?? $input['numEmpleado'] ?? $input['correo'] ?? ''],'login',254));
        $password=$input['password'] ?? '';
        $matches=Store::rows('SELECT u.*,r.code AS role FROM users u JOIN roles r ON r.id=u.role_id WHERE LOWER(u.login_id)=? OR LOWER(u.email)=? LIMIT 2',[$identifier,$identifier]);
        $user=count($matches)===1 ? $matches[0] : null;
        if (!$user || !is_string($password) || !password_verify($password,$user['password_hash'])) {
            throw new ApiException(401,'INVALID_CREDENTIALS','Los datos de acceso no son correctos.');
        }
        if ($user['status']!=='ACTIVE') {
            throw new ApiException(403,'ACCOUNT_INACTIVE','La cuenta no está activa.',['estadoCuenta'=>$user['status']]);
        }
        if (!in_array($user['role'],['GUARDIA','PROPIETARIO'],true)) {
            throw new ApiException(403,'WEB_ACCOUNT','Esta cuenta utiliza el portal de administración web.');
        }
        OwnerApproval::requireApproved($user);
        return Store::transaction(static function () use ($user): array {
            $current=Store::row('SELECT u.*,r.code AS role FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=? FOR UPDATE',[$user['id']]);
            if (!$current || $current['status']!=='ACTIVE') { throw new ApiException(403,'ACCOUNT_INACTIVE','La cuenta no está activa.'); }
            OwnerApproval::requireApproved($current);
            $payload=self::sessionPayload($current);
            $payload['token']=self::issue($current);
            Store::audit((int)$current['id'],'MOBILE_LOGIN','users:' . $current['id'],['role'=>$current['role']]);
            return $payload;
        });
    }

    public static function logout(): void
    {
        $user = self::user();
        Store::transaction(static function () use ($user): void {
            Store::query('UPDATE auth_sessions SET revoked_at=UTC_TIMESTAMP(6) WHERE id=?',[$user['session_id']]);
            Store::audit((int)$user['id'],'MOBILE_LOGOUT','auth_sessions:' . $user['session_id']);
        });
    }
    public static function changePassword(array $input): void
    {
        $user = self::user();
        $old = $input['passwordActual'] ?? '';
        $new = Validate::password($input,'passwordNueva');
        if (!is_string($old) || !password_verify($old,$user['password_hash'])) { throw new ApiException(400,'WRONG_PASSWORD','La contraseña actual no es correcta.'); }
        if (hash_equals($old,$new)) { throw new ApiException(400,'PASSWORD_REUSED','Elige una contraseña distinta.'); }
        Store::transaction(static function () use ($user,$new): void {
            Store::query('UPDATE users SET password_hash=?,must_change_password=0 WHERE id=?',[password_hash($new,PASSWORD_DEFAULT),$user['id']]);
            Store::query('UPDATE auth_sessions SET revoked_at=UTC_TIMESTAMP(6) WHERE user_id=? AND id<>?',[$user['id'],$user['session_id']]);
            Store::audit((int)$user['id'],'PASSWORD_CHANGED','users:' . $user['id']);
        });
    }
}
