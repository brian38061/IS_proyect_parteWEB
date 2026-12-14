<?php
declare(strict_types=1);

namespace DevShark\Models\Auditoria;

use DevShark\Models\BaseModel;

final class AuditoriaModel extends BaseModel
{
    protected const SELECT = 'SELECT a.id, COALESCE(u.full_name, \'Sistema\') AS full_name, a.operation, a.object_ref, a.origin, a.result, a.occurred_at FROM audit_logs a LEFT JOIN users u ON u.id = a.actor_id';
    protected const SEARCH = ['full_name', 'operation', 'object_ref'];
    protected const FILTERS = [
    'date' => 'occurred_at'
];
}
