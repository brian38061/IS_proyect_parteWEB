<?php
declare(strict_types=1);

namespace DevShark\Controllers\Auditoria;

use DevShark\Controllers\ModuleController;
use DevShark\Models\Auditoria\AuditoriaModel;

final class AuditoriaController extends ModuleController
{
    public function index(): void
    {
        $this->listing('auditoria', new AuditoriaModel());
    }
}
