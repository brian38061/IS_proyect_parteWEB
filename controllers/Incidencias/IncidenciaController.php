<?php
declare(strict_types=1);

namespace DevShark\Controllers\Incidencias;

use DevShark\Controllers\ModuleController;
use DevShark\Models\Incidencias\IncidenciaModel;

final class IncidenciaController extends ModuleController
{
    public function index(): void
    {
        $this->listing('incidencias', new IncidenciaModel());
    }
}
