<?php
declare(strict_types=1);
namespace DevShark\Controllers\Accesos;
use DevShark\Controllers\ModuleController;
use DevShark\Models\Accesos\AccesoModel;
use DevShark\Models\Accesos\DentroModel;
final class AccesoController extends ModuleController
{
    public function index(): void { $this->listing('movimientos', new AccesoModel()); }
    public function inside(): void { $this->listing('dentro', new DentroModel()); }
}
