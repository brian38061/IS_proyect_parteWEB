<?php
declare(strict_types=1);

namespace DevShark\Models\Configuracion;

use DevShark\Models\BaseModel;

final class PeriodoModel extends BaseModel
{
    protected const SELECT = 'SELECT id, name, starts_on, ends_on, status FROM academic_periods';
    protected const SEARCH = ['name'];
    protected const FILTERS = [
    'status' => 'status'
];
}
