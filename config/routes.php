<?php
declare(strict_types=1);

use DevShark\Controllers\Auth\AuthController;
use DevShark\Controllers\Dashboard\DashboardController;
use DevShark\Controllers\Usuarios\UsuarioController;
use DevShark\Controllers\Motocicletas\MotocicletaController;
use DevShark\Controllers\Accesos\AccesoController;
use DevShark\Controllers\Incidencias\IncidenciaController;
use DevShark\Controllers\Reportes\ReporteController;
use DevShark\Controllers\Notificaciones\NotificacionController;
use DevShark\Controllers\Auditoria\AuditoriaController;
use DevShark\Controllers\Configuracion\ConfiguracionController;

// Mismo punto de entrada y patrón ?page=... de FieldService.
return [
    'login' => [AuthController::class, 'login', 'GET', false],
    'do_login' => [AuthController::class, 'authenticate', 'POST', false],
    'logout' => [AuthController::class, 'logout', 'POST', true],
    'dashboard' => [DashboardController::class, 'index', 'GET', true],
    'usuarios' => [UsuarioController::class, 'index', 'GET', true],
    'motocicletas' => [MotocicletaController::class, 'index', 'GET', true],
    'movimientos' => [AccesoController::class, 'index', 'GET', true],
    'dentro' => [AccesoController::class, 'inside', 'GET', true],
    'incidencias' => [IncidenciaController::class, 'index', 'GET', true],
    'reportes' => [ReporteController::class, 'index', 'GET', true],
    'reportes-csv' => [ReporteController::class, 'csv', 'GET', true],
    'notificaciones' => [NotificacionController::class, 'index', 'GET', true],
    'auditoria' => [AuditoriaController::class, 'index', 'GET', true],
    'padron' => [ConfiguracionController::class, 'roster', 'GET', true],
    'periodos' => [ConfiguracionController::class, 'periods', 'GET', true],
    'casetas' => [ConfiguracionController::class, 'points', 'GET', true],
    'gestion-institucional' => [\DevShark\Controllers\Configuracion\IntegrationController::class, 'index', 'GET', true],
    'gestion-guardar' => [\DevShark\Controllers\Configuracion\IntegrationController::class, 'submit', 'POST', true],
    'registro-detalle' => [\DevShark\Controllers\Configuracion\IntegrationController::class, 'detail', 'GET', true],
    'documento-privado' => [\DevShark\Controllers\Configuracion\IntegrationController::class, 'file', 'GET', true],
    'configuracion' => [ConfiguracionController::class, 'index', 'GET', true],
];
