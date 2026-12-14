<?php
declare(strict_types=1);

namespace DevShark\Models\Usuarios;

use DevShark\Models\BaseModel;

final class UsuarioModel extends BaseModel
{
    protected const SELECT = 'SELECT u.id, u.full_name, u.login_id, u.email, t.code AS user_type, r.code AS role, u.status, CASE WHEN r.code = \'PROPIETARIO\' THEN u.owner_review_status ELSE NULL END AS owner_review_status, u.created_at AS occurred_at FROM users u JOIN roles r ON r.id = u.role_id JOIN user_types t ON t.id = u.type_id';
    protected const SEARCH = ['full_name', 'login_id', 'email'];
    protected const FILTERS = [
    'status' => 'status'
];
}
