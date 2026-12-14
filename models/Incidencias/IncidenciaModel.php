<?php
declare(strict_types=1);

namespace DevShark\Models\Incidencias;

use DevShark\Models\BaseModel;

final class IncidenciaModel extends BaseModel
{
    protected const SELECT = 'SELECT i.id, i.incident_type, m.plate, i.severity, i.description, i.status, i.created_at AS occurred_at FROM incidents i LEFT JOIN motorcycles m ON m.id = i.motorcycle_id';
    protected const SEARCH = ['incident_type', 'plate', 'description'];
    protected const FILTERS = [
    'status' => 'status',
    'date' => 'occurred_at'
];
}
