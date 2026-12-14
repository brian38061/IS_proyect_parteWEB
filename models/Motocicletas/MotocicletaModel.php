<?php
declare(strict_types=1);

namespace DevShark\Models\Motocicletas;

use DevShark\Models\BaseModel;

final class MotocicletaModel extends BaseModel
{
    protected const SELECT = 'SELECT m.id, m.plate, m.brand, m.model, m.color, m.status, u.full_name, m.created_at AS occurred_at FROM motorcycles m LEFT JOIN user_motorcycles um ON um.motorcycle_id = m.id AND um.active = 1 LEFT JOIN users u ON u.id = um.user_id';
    protected const SEARCH = ['plate', 'brand', 'model', 'full_name'];
    protected const FILTERS = [
    'status' => 'status'
];
}
