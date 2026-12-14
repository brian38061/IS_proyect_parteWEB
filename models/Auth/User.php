<?php
declare(strict_types=1);

namespace DevShark\Models\Auth;

use DevShark\Config\Database;

final class User
{
    public static function find(int $id): ?array
    {
        return self::lookup('u.id', $id);
    }

    public static function findByLogin(string $login): ?array
    {
        return self::lookup('u.login_id', mb_strtolower(trim($login)));
    }

    private static function lookup(string $column, string|int $value): ?array
    {
        $query = Database::connect()->prepare(
            'SELECT u.id, u.full_name, u.login_id, u.password_hash, u.status, r.code AS role
             FROM users u JOIN roles r ON r.id = u.role_id WHERE ' . $column . ' = ? LIMIT 1'
        );
        $query->execute([$value]);
        return $query->fetch() ?: null;
    }
}
