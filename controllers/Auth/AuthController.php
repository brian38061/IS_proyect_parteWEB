<?php
declare(strict_types=1);

namespace DevShark\Controllers\Auth;

use DevShark\Includes\Auth;
use DevShark\Models\Auth\User;
use DevShark\Services\Audit\AuditService;
use DevShark\Utils\Input;
use DevShark\Utils\LoginRateLimiter;

final class AuthController
{
    public function login(): void
    {
        if (Auth::user() && !is_preview()) {
            redirect('dashboard');
        }
        render('auth/login', ['pageTitle' => 'Iniciar sesión'], 'auth/layout');
    }

    public function authenticate(): void
    {
        $login = mb_strtolower(Input::text($_POST, 'login', 80));
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $limiter = new LoginRateLimiter($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        if (!$limiter->allow()) {
            flash('error', 'Demasiados intentos. Espera 15 minutos antes de volver a intentar.');
            redirect('login');
        }
        $user = User::findByLogin($login);
        if (!$user || !password_verify($password, $user['password_hash'])
            || $user['status'] !== 'ACTIVE' || $user['role'] !== 'SUPERADMINISTRADOR') {
            flash('error', 'No fue posible iniciar sesión. Revisa tus datos de acceso.');
            redirect('login');
        }

        AuditService::record((int)$user['id'], 'AUTH_LOGIN', 'users:' . $user['id'], 'SUCCESS');
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['last_activity'] = time();
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        redirect('dashboard');
    }

    public function logout(): void
    {
        $userId = (int)($_SESSION['user_id'] ?? 0);
        if ($userId) {
            AuditService::record($userId, 'AUTH_LOGOUT', 'users:' . $userId, 'SUCCESS');
        }
        $_SESSION = [];
        session_regenerate_id(true);
        redirect('login');
    }
}
