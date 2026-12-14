<?php
declare(strict_types=1);

function config(string $key): mixed
{
    return $GLOBALS['app_config'][$key] ?? null;
}

function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_local_request(): bool
{
    return in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
}

function is_preview(): bool
{
    return config('allow_preview') && is_local_request()
        && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET'
        && ($_GET['preview'] ?? '') === '1';
}

function url(string $path = ''): string
{
    return (config('base_path') ?: '') . '/' . ltrim($path, '/');
}

function route_url(string $page, array $params = []): string
{
    if (is_preview() && !in_array($page, ['login', 'do_login', 'logout'], true)) {
        $params['preview'] = '1';
    }
    return url('index.php?' . http_build_query(['page' => $page] + $params));
}

function asset(string $path): string
{
    return url($path);
}

function redirect(string $page): never
{
    header('Location: ' . route_url($page), true, 303);
    exit;
}

function render(string $view, array $data = [], string $layout = 'layout'): void
{
    extract($data, EXTR_SKIP);
    ob_start();
    require DEVSHARK_ROOT . '/views/' . $view . '.php';
    $content = ob_get_clean();
    require DEVSHARK_ROOT . '/views/' . $layout . '.php';
}

function abort_page(int $status, string $title, string $message): never
{
    http_response_code($status);
    render('errors/error', compact('status', 'title', 'message'), 'auth/layout');
    exit;
}

function flash(string $key, ?string $value = null): ?string
{
    if ($value !== null) {
        $_SESSION['flash'][$key] = $value;
        return null;
    }
    $message = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $message;
}

function display_date(?string $value, string $format = 'd/m/Y H:i'): string
{
    if (!$value) {
        return '—';
    }
    return (new DateTimeImmutable($value, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone(config('timezone')))->format($format);
}

function status_label(string $value): string
{
    return [
        'ACTIVE' => 'Activo', 'SUSPENDED' => 'Suspendido', 'REJECTED' => 'Rechazado',
        'INACTIVE' => 'Baja', 'PENDING' => 'Pendiente', 'APPROVED' => 'Aprobada',
        'OPEN' => 'Abierta', 'CLOSED' => 'Cerrada', 'IN_REVIEW' => 'En revisión',
        'RESOLVED' => 'Resuelta', 'INFO' => 'Informativa', 'WARNING' => 'Preventiva',
        'CRITICAL' => 'Crítica', 'PANEL' => 'Panel web', 'PUSH' => 'Push',
        'SENT' => 'Enviada', 'READ' => 'Leída', 'FAILED' => 'Fallida',
        'PREPARADO' => 'Preparado', 'VIGENTE' => 'Vigente', 'CERRADO' => 'Cerrado',
        'SUPERADMINISTRADOR' => 'Superadministrador', 'GUARDIA' => 'Guardia',
        'PROPIETARIO' => 'Propietario', 'ESTUDIANTE' => 'Estudiante',
        'PROFESOR' => 'Profesor', 'TRABAJADOR' => 'Trabajador', 'STAFF' => 'Personal de seguridad',
    ][$value] ?? $value;
}

function icon(string $name, string $class = ''): string
{
    $icons = require DEVSHARK_ROOT . '/includes/icons.php';
    return '<svg class="icon ' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . ($icons[$name] ?? $icons['grid']) . '</svg>';
}
