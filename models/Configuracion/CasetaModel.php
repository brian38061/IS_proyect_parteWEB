<?php
declare(strict_types=1);

namespace DevShark\Models\Configuracion;

use DevShark\Models\BaseModel;

final class CasetaModel extends BaseModel
{
    protected const SELECT = 'SELECT id, name, allow_entry, allow_exit, active FROM access_points';
    protected const SEARCH = ['name'];
    protected const FILTERS = [

];
}
