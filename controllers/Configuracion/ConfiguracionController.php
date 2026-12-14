<?php
declare(strict_types=1);
namespace DevShark\Controllers\Configuracion;
use DevShark\Controllers\ModuleController;
use DevShark\Models\Configuracion\PadronModel;
use DevShark\Models\Configuracion\PeriodoModel;
use DevShark\Models\Configuracion\CasetaModel;
final class ConfiguracionController extends ModuleController
{
    public function roster(): void { $this->listing('padron', new PadronModel()); }
    public function periods(): void { $this->listing('periodos', new PeriodoModel()); }
    public function points(): void { $this->listing('casetas', new CasetaModel()); }
    public function index(): void
    {
        render('superAdmin/configuracion/index', ['pageTitle' => 'Configuración', 'section' => 'configuracion']);
    }
}
