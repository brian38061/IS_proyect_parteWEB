<?php
declare(strict_types=1);

namespace DevShark\Models\Reportes;

use DevShark\Models\BaseModel;

final class ReporteModel extends BaseModel
{
    protected const SELECT = 'SELECT s.id, m.plate, u.full_name, p.name AS entry_point, x.name AS exit_point, s.entry_point_id AS point_id, s.entered_at AS occurred_at, s.exited_at, s.status FROM access_sessions s JOIN motorcycles m ON m.id = s.motorcycle_id JOIN user_motorcycles um ON um.id = s.association_id JOIN users u ON u.id = um.user_id JOIN access_points p ON p.id = s.entry_point_id LEFT JOIN access_points x ON x.id = s.exit_point_id';
    protected const SEARCH = ['plate', 'full_name'];
    protected const FILTERS = [
    'status' => 'status',
    'point' => 'point_id',
    'date' => 'occurred_at'
];
}
