<?php
declare(strict_types=1);

namespace DevShark\Controllers\Notificaciones;

use DevShark\Controllers\ModuleController;
use DevShark\Models\Notificaciones\NotificacionModel;

final class NotificacionController extends ModuleController
{
    public function index(): void
    {
        $this->listing('notificaciones', new NotificacionModel());
    }
}
