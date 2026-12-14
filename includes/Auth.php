<?php
declare(strict_types=1);

namespace DevShark\Includes;

use DevShark\Models\Auth\User;

final class Auth
{
    public static function user(): ?array
    {
        if (is_preview()) {
            return ['id' => 0, 'full_name' => 'Vista previa local', 'role' => 'SUPERADMINISTRADOR'];
        }
        if (empty($_SESSION['user_id'])) {
            return null;
        }
        if (time() - (int)($_SESSION['last_activity'] ?? 0) > config('session_timeout')) {
            unset($_SESSION['user_id'], $_SESSION['last_activity']);
            return null;
        }
        $user = User::find((int)$_SESSION['user_id']);
        if (!$user || $user['status'] !== 'ACTIVE') {
            unset($_SESSION['user_id'], $_SESSION['last_activity']);
            return null;
        }
        $_SESSION['last_activity'] = time();
        return $user;
    }

    public static function requireAdmin(): void
    {
        $user = self::user();
        if (!$user) {
            redirect('login');
        }
        if ($user['role'] !== 'SUPERADMINISTRADOR') {
            abort_page(403, 'Acceso restringido', 'El panel web está disponible para el superadministrador.');
        }
    }
}
