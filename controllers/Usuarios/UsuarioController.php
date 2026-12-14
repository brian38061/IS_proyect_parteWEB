<?php
declare(strict_types=1);

namespace DevShark\Controllers\Usuarios;

use DevShark\Controllers\ModuleController;
use DevShark\Models\Usuarios\UsuarioModel;

final class UsuarioController extends ModuleController
{
    public function index(): void
    {
        $this->listing('usuarios', new UsuarioModel());
    }
}
