<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
use DevShark\Services\Configuration\InstallationService;
use DevShark\Utils\LoginRateLimiter;
use DevShark\Utils\ApiException;
$error=null; $done=false;
if (config('environment')==='production' && (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS']==='off')) {
    abort_page(426,'Abre la instalación con HTTPS','Usa https://devshark.com.mx/setup.php para proteger tus datos de conexión.');
}
$locked=is_file(InstallationService::lockPath());
if (($_SERVER['REQUEST_METHOD'] ?? 'GET')==='POST' && !$locked) {
    csrf_verify();
    try {
        $limiter=new LoginRateLimiter('setup:' . ($_SERVER['REMOTE_ADDR'] ?? ''));
        if (!$limiter->allow()) { throw new ApiException(429,'RATE_LIMIT','Espera 15 minutos antes de volver a intentar.'); }
        InstallationService::install($_POST);
        $done=true; $locked=true;
    } catch (ApiException $exception) { $error=$exception->getMessage(); }
    catch (PDOException $exception) {
        error_log('[DevShark setup] ' . $exception->getMessage());
        $error='No se pudo completar la instalación. Revisa la base, el usuario, su contraseña y los permisos asignados en cPanel.';
    } catch (Throwable $exception) {
        error_log('[DevShark setup] ' . $exception->getMessage());
        $error='No se pudo completar la instalación. Revisa el registro privado del servidor.';
    }
}
render('auth/setup',['pageTitle'=>'Instalar DevShark','error'=>$error,'locked'=>$locked,'done'=>$done],'auth/layout');
