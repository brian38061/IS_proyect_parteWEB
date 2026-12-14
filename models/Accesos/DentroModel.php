<?php
declare(strict_types=1);

namespace DevShark\Models\Accesos;

use DevShark\Models\BaseModel;

final class DentroModel extends BaseModel
{
    protected const SELECT = 'SELECT s.id, m.plate, m.brand, u.full_name, p.name AS entry_point, s.entry_point_id AS point_id, s.entered_at AS occurred_at FROM open_accesses o JOIN access_sessions s ON s.id = o.session_id JOIN motorcycles m ON m.id = o.motorcycle_id JOIN user_motorcycles um ON um.id = s.association_id JOIN users u ON u.id = um.user_id JOIN access_points p ON p.id = s.entry_point_id';
    protected const SEARCH = ['plate', 'full_name'];
    protected const FILTERS = [
    'point' => 'point_id'
];
}
