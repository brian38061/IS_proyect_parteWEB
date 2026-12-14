<?php
declare(strict_types=1);
define('DEVSHARK_API',true);
require dirname(__DIR__,2) . '/includes/bootstrap.php';

use DevShark\Services\Auth\MobileAuth;
use DevShark\Services\Auth\OwnerRegistration;
use DevShark\Services\Motorcycles\MotorcycleService;
use DevShark\Services\QR\QrService;
use DevShark\Services\Access\AccessService;
use DevShark\Services\Incidents\IncidentService;
use DevShark\Services\Shared\Store;
use DevShark\Utils\ApiException;

header('Content-Type: application/json; charset=utf-8');
$requestId=bin2hex(random_bytes(8));
header('X-Request-ID: ' . $requestId);
function api_reply(mixed $body = null, int $status = 200): never
{
    http_response_code($status);
    if ($status !== 204) { echo json_encode($body,JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR); }
    exit;
}
function api_input(): array
{
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 32*1024*1024) { throw new ApiException(413,'BODY_TOO_LARGE','La solicitud excede el tamaño permitido.'); }
    if (str_starts_with(strtolower($_SERVER['CONTENT_TYPE'] ?? ''),'application/json')) {
        $raw=file_get_contents('php://input',false,null,0,1024*1024+1);
        if (strlen($raw)>1024*1024) { throw new ApiException(413,'BODY_TOO_LARGE','La solicitud excede el tamaño permitido.'); }
        try { $data=json_decode($raw,true,32,JSON_THROW_ON_ERROR); }
        catch (JsonException) { throw new ApiException(400,'INVALID_JSON','La solicitud no contiene JSON válido.'); }
        if (!is_array($data) || array_is_list($data) && $data !== []) { throw new ApiException(400,'INVALID_JSON','La solicitud debe contener un objeto JSON.'); }
        return $data;
    }
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0)>0 && !$_POST && !$_FILES) { throw new ApiException(413,'UPLOAD_LIMIT','La carga excede el límite configurado en el hosting.'); }
    return $_POST;
}
function api_scan(array $guard, array $input, bool $confirm): array
{
    try { return $confirm ? AccessService::confirm($guard,$input) : AccessService::scan($guard,$input); }
    catch (ApiException $error) {
        if (in_array($error->errorCode,['INVALID_QR','QR_EXPIRED','ACCESS_STATE_CHANGED','MOTORCYCLE_NOT_AUTHORIZED'],true)) {
            try { IncidentService::report($guard,['tipo'=>$error->errorCode,'descripcion'=>$error->getMessage(),'caseta'=>$input['caseta'] ?? '','placa'=>'']); }
            catch (Throwable $reportError) { error_log('[DevShark API] Incident reporting failed: ' . $reportError->getMessage()); }
        }
        throw $error;
    }
}
try {
    $isHttps=!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    if (config('environment') === 'production' && !$isHttps) { throw new ApiException(426,'HTTPS_REQUIRED','Utiliza HTTPS para acceder al servicio.'); }
    $path=parse_url($_SERVER['REQUEST_URI'] ?? '',PHP_URL_PATH) ?: '';
    $marker=strpos($path,'/api/v1/');
    $fromPath=$marker === false ? '' : substr($path,$marker+8);
    $route=is_string($_GET['route'] ?? null) ? trim($_GET['route'],'/') : trim($fromPath,'/');
    if ($route === '' || $route === 'index.php') { $route=($_GET['resource'] ?? '') === 'health' ? 'health' : ''; }
    $_GET['route']=$route;
    $method=$_SERVER['REQUEST_METHOD'] ?? 'GET';
    $known=[
        'health'=>'GET','auth/session'=>'GET','auth/login'=>'POST','auth/logout'=>'POST','auth/change-password'=>'POST',
        'user/auth/login'=>'POST','user/auth/registro'=>'POST','user/auth/verificar'=>'POST',
        'user/auth/verificar/reenviar'=>'POST','user/auth/recuperar'=>'POST','user/auth/recuperar/confirmar'=>'POST',
        'user/motos'=>'GET','user/moto'=>'POST','user/perfil'=>'GET','user/historial'=>'GET','user/qr'=>'GET',
        'guard/validar'=>'POST','guard/acceso'=>'POST','guard/incidencia'=>'POST','guard/resumen-hoy'=>'GET',
    ];
    $delete=preg_match('#^user/moto/([1-9][0-9]*)$#D',$route,$match) === 1;
    if ($delete) { $known[$route]='DELETE'; }
    if (!isset($known[$route])) { throw new ApiException(404,'ROUTE_NOT_FOUND','La ruta no existe.'); }
    if ($method !== $known[$route]) { header('Allow: ' . $known[$route]); throw new ApiException(405,'METHOD_NOT_ALLOWED','Método no permitido.'); }
    $input=$method === 'POST' ? api_input() : [];
    if ($delete) { MotorcycleService::remove(MobileAuth::user('PROPIETARIO'),(int)$match[1]); api_reply(null,204); }
    switch ($route) {
        case 'health':
            Store::value('SELECT 1');
            if (Store::value("SELECT version FROM schema_migrations WHERE version='001_mobile_integration'") !== '001_mobile_integration') { throw new ApiException(503,'MIGRATION_REQUIRED','Falta instalar la migración móvil en el servidor.'); }
            if (Store::value("SELECT version FROM schema_migrations WHERE version='002_manual_owner_approval'")!=='002_manual_owner_approval') { throw new ApiException(503,'MIGRATION_REQUIRED','Falta aplicar 002_manual_owner_approval.sql.'); }
            require DEVSHARK_ROOT . '/config/security.php';
            api_reply(['service'=>'DevShark','apiVersion'=>'v1','status'=>'ok','database'=>'connected']);
        case 'auth/login': api_reply(MobileAuth::unifiedLogin($input));
        case 'auth/session': api_reply(MobileAuth::sessionPayload(MobileAuth::user()));
        case 'user/auth/login': api_reply(MobileAuth::login($input,false));
        case 'auth/logout': MobileAuth::logout(); api_reply(null,204);
        case 'auth/change-password': MobileAuth::changePassword($input); api_reply(null,204);
        case 'user/auth/registro': api_reply(OwnerRegistration::register($input),201);
        case 'user/auth/verificar':
        case 'user/auth/verificar/reenviar':
        case 'user/auth/recuperar':
        case 'user/auth/recuperar/confirmar': OwnerRegistration::emailFlowRemoved();
        case 'user/motos': api_reply(MotorcycleService::list((int)MobileAuth::user('PROPIETARIO')['id']));
        case 'user/moto': api_reply(MotorcycleService::create(MobileAuth::user('PROPIETARIO'),$input),201);
        case 'user/perfil': api_reply(MotorcycleService::profile(MobileAuth::user('PROPIETARIO')));
        case 'user/historial': api_reply(MotorcycleService::history(MobileAuth::user('PROPIETARIO')));
        case 'user/qr': api_reply(QrService::current(MobileAuth::user('PROPIETARIO')));
        case 'guard/validar': api_reply(api_scan(MobileAuth::user('GUARDIA'),$input,false));
        case 'guard/acceso': api_reply(api_scan(MobileAuth::user('GUARDIA'),$input,true),201);
        case 'guard/incidencia': IncidentService::report(MobileAuth::user('GUARDIA'),$input); api_reply(null,204);
        case 'guard/resumen-hoy':
            MobileAuth::user('GUARDIA');
            api_reply(AccessService::summary(is_string($_GET['caseta'] ?? null) ? $_GET['caseta'] : ''));
    }
} catch (ApiException $error) {
    api_reply(['error'=>$error->getMessage(),'code'=>$error->errorCode,'requestId'=>$requestId]+$error->extra,$error->status);
} catch (PDOException $error) {
    if ($error->getCode() === '23000') { api_reply(['error'=>'El registro ya existe o cambió durante la operación.','code'=>'DATA_CONFLICT','requestId'=>$requestId],409); }
    error_log('[DevShark API ' . $requestId . '] ' . $error->getMessage());
    api_reply(['error'=>'El servicio de datos no está disponible. Revisa la instalación del servidor.','code'=>'DATABASE_UNAVAILABLE','requestId'=>$requestId],503);
} catch (Throwable $error) {
    error_log('[DevShark API ' . $requestId . '] ' . $error->getMessage());
    api_reply(['error'=>'No fue posible completar la operación.','code'=>'SERVER_ERROR','requestId'=>$requestId],500);
}
