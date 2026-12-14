<?php
declare(strict_types=1);

namespace DevShark\Controllers\Motocicletas;

use DevShark\Controllers\ModuleController;
use DevShark\Models\Motocicletas\MotocicletaModel;

final class MotocicletaController extends ModuleController
{
    public function index(): void
    {
        $this->listing('motocicletas', new MotocicletaModel());
    }
}
