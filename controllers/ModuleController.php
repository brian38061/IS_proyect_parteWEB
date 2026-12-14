<?php
declare(strict_types=1);

namespace DevShark\Controllers;

use DevShark\Models\BaseModel;
use DevShark\Utils\Input;

abstract class ModuleController
{
    protected function listing(string $key, BaseModel $model): void
    {
        $modules = require DEVSHARK_ROOT . '/config/modules.php';
        $module = $modules[$key];
        $filters = Input::filters($module['statuses'] ?? []);
        $result = $model->page($filters);
        render('superAdmin/' . $module['view'], [
            'pageTitle' => $module['title'], 'section' => $key, 'module' => $module,
            'filters' => $filters, 'result' => $result,
            'pageCss' => ['css/superAdmin/modules.css'], 'pageJs' => ['js/superAdmin/listados.js'],
        ]);
    }
}
