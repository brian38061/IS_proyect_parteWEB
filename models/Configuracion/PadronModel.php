<?php
declare(strict_types=1);

namespace DevShark\Models\Configuracion;

use DevShark\Models\BaseModel;

final class PadronModel extends BaseModel
{
    protected const SELECT = 'SELECT p.id, p.institutional_id, p.full_name, t.code AS user_type, a.name AS period, p.eligible FROM institutional_roster p JOIN user_types t ON t.id = p.type_id JOIN academic_periods a ON a.id = p.period_id';
    protected const SEARCH = ['institutional_id', 'full_name', 'period'];
    protected const FILTERS = [

];
}
