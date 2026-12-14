<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

use DevShark\Includes\Auth;

$routes = require __DIR__ . '/config/routes.php';
$page = is_string($_GET['page'] ?? null) ? $_GET['page'] : 'login';
$route = $routes[$page] ?? null;

try {
    if (!$route) {
        abort_page(404, 'Página no encontrada', 'La dirección solicitada no existe.');
    }
    [$controller, $action, $method, $protected] = $route;
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== $method) {
        header('Allow: ' . $method);
        abort_page(405, 'Método no permitido', 'Esta dirección no acepta esta operación.');
    }
    if ($protected) {
        Auth::requireAdmin();
    }
    if ($method === 'POST') {
        csrf_verify();
    }
    (new $controller())->$action();
} catch (\DevShark\Utils\ApiException $exception) {
    abort_page($exception->status,'No se pudo completar la operación',$exception->getMessage());
} catch (PDOException $exception) {
    error_log('[DevShark] Database: ' . $exception->getMessage());
    abort_page(503, 'No se pudo conectar con los datos', 'Revisa la configuración de MySQL e importa el esquema de DevShark. Puedes consultar los pasos en README.md.');
} catch (Throwable $exception) {
    error_log('[DevShark] ' . $exception->getMessage());
    abort_page(500, 'No se pudo abrir esta página', 'Intenta de nuevo. El detalle del error quedó en el registro del servidor.');
}
