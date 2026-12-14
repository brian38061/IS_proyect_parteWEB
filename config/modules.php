<?php
declare(strict_types=1);

return [
    'usuarios' => [
    'key' => 'usuarios',
    'view' => 'usuarios/index',
    'title' => 'Usuarios',
    'subtitle' => 'Consulta las cuentas de la comunidad y del personal de seguridad.',
    'icon' => 'users',
    'empty' => 'Aún no hay usuarios registrados',
    'help' => 'Las cuentas registradas aparecerán aquí con su rol y estado.',
    'statuses' => ['ACTIVE', 'SUSPENDED', 'REJECTED', 'INACTIVE'],
    'columns' => [
    'full_name' => ['Nombre', 'text'],
    'login_id' => ['Identificador', 'mono'],
    'user_type' => ['Tipo', 'label'],
    'role' => ['Rol', 'label'],
    'owner_review_status' => ['Revisión de cuenta', 'status'],
    'status' => ['Estado', 'status']
]
],
    'motocicletas' => [
    'key' => 'motocicletas',
    'view' => 'motocicletas/index',
    'title' => 'Motocicletas',
    'subtitle' => 'Padrón vehicular, propietarios y autorizaciones de acceso.',
    'icon' => 'bike',
    'empty' => 'El padrón vehicular está vacío',
    'help' => 'Aquí podrás consultar las motocicletas y sus estados de autorización.',
    'statuses' => ['PENDING', 'APPROVED', 'REJECTED', 'SUSPENDED', 'INACTIVE'],
    'columns' => [
    'plate' => ['Placa', 'mono'],
    'brand' => ['Marca', 'text'],
    'model' => ['Modelo', 'text'],
    'full_name' => ['Propietario', 'text'],
    'status' => ['Estado', 'status']
]
],
    'movimientos' => [
    'key' => 'movimientos',
    'view' => 'accesos/movimientos',
    'title' => 'Movimientos',
    'subtitle' => 'Historial de estancias, entradas y salidas por caseta.',
    'icon' => 'arrows',
    'empty' => 'Todavía no hay movimientos',
    'help' => 'Las entradas y salidas confirmadas desde Android se consultarán aquí.',
    'statuses' => ['OPEN', 'CLOSED'],
    'dates' => true,
    'points' => true,
    'columns' => [
    'plate' => ['Placa', 'mono'],
    'full_name' => ['Propietario', 'text'],
    'entry_point' => ['Caseta de entrada', 'text'],
    'occurred_at' => ['Entrada', 'datetime'],
    'exited_at' => ['Salida', 'datetime'],
    'status' => ['Estancia', 'status']
]
],
    'dentro' => [
    'key' => 'dentro',
    'view' => 'accesos/dentro',
    'title' => 'Dentro de ESCOM',
    'subtitle' => 'Motocicletas que tienen una estancia abierta en las instalaciones.',
    'icon' => 'inside',
    'empty' => 'No hay motocicletas dentro',
    'help' => 'Las estancias abiertas aparecerán con su propietario y hora de entrada.',
    'points' => true,
    'columns' => [
    'plate' => ['Placa', 'mono'],
    'full_name' => ['Propietario', 'text'],
    'brand' => ['Marca', 'text'],
    'entry_point' => ['Caseta', 'text'],
    'occurred_at' => ['Hora de entrada', 'datetime']
]
],
    'incidencias' => [
    'key' => 'incidencias',
    'view' => 'incidencias/index',
    'title' => 'Incidencias',
    'subtitle' => 'Seguimiento de eventos informativos, preventivos y críticos.',
    'icon' => 'alert',
    'empty' => 'No hay incidencias registradas',
    'help' => 'Los eventos reportados aparecerán aquí para su seguimiento.',
    'statuses' => ['OPEN', 'IN_REVIEW', 'RESOLVED'],
    'dates' => true,
    'columns' => [
    'incident_type' => ['Tipo', 'text'],
    'plate' => ['Placa', 'mono'],
    'severity' => ['Severidad', 'status'],
    'description' => ['Descripción', 'text'],
    'status' => ['Estado', 'status'],
    'occurred_at' => ['Registro', 'datetime']
]
],
    'reportes' => [
    'key' => 'reportes',
    'view' => 'reportes/index',
    'title' => 'Reportes',
    'subtitle' => 'Consulta las estancias por periodo y descarga los resultados en CSV.',
    'icon' => 'chart',
    'empty' => 'No hay datos para este reporte',
    'help' => 'Ajusta los filtros o vuelve cuando se hayan registrado accesos.',
    'statuses' => ['OPEN', 'CLOSED'],
    'dates' => true,
    'points' => true,
    'columns' => [
    'plate' => ['Placa', 'mono'],
    'full_name' => ['Propietario', 'text'],
    'entry_point' => ['Caseta de entrada', 'text'],
    'occurred_at' => ['Entrada', 'datetime'],
    'exit_point' => ['Caseta de salida', 'text'],
    'exited_at' => ['Salida', 'datetime'],
    'status' => ['Estado', 'status']
]
],
    'notificaciones' => [
    'key' => 'notificaciones',
    'view' => 'notificaciones/index',
    'title' => 'Notificaciones',
    'subtitle' => 'Avisos dirigidos a tu cuenta de administración.',
    'icon' => 'bell',
    'empty' => 'No tienes notificaciones',
    'help' => 'Los avisos del panel se mostrarán aquí cuando haya nuevos eventos.',
    'statuses' => ['PENDING', 'SENT', 'READ', 'FAILED'],
    'columns' => [
    'event_type' => ['Evento', 'text'],
    'channel' => ['Canal', 'label'],
    'status' => ['Estado', 'status'],
    'occurred_at' => ['Fecha', 'datetime']
]
],
    'auditoria' => [
    'key' => 'auditoria',
    'view' => 'auditoria/index',
    'title' => 'Auditoría',
    'subtitle' => 'Bitácora de solo lectura para reconstruir las acciones del sistema.',
    'icon' => 'audit',
    'empty' => 'La bitácora no tiene registros',
    'help' => 'Las operaciones auditadas aparecerán aquí con su actor y resultado.',
    'dates' => true,
    'columns' => [
    'full_name' => ['Responsable', 'text'],
    'operation' => ['Operación', 'mono'],
    'object_ref' => ['Referencia', 'mono'],
    'origin' => ['Origen', 'text'],
    'result' => ['Resultado', 'text'],
    'occurred_at' => ['Fecha', 'datetime']
]
],
    'padron' => [
    'key' => 'padron',
    'view' => 'configuracion/padron',
    'title' => 'Padrón institucional',
    'subtitle' => 'Elegibilidad de estudiantes, profesores y trabajadores por periodo.',
    'icon' => 'book',
    'empty' => 'El padrón aún no tiene registros',
    'help' => 'Los registros institucionales cargados se consultarán por identificador y periodo.',
    'columns' => [
    'institutional_id' => ['Identificador', 'mono'],
    'full_name' => ['Nombre completo', 'text'],
    'user_type' => ['Tipo', 'label'],
    'period' => ['Periodo', 'text'],
    'eligible' => ['Vigente', 'boolean']
]
],
    'periodos' => [
    'key' => 'periodos',
    'view' => 'configuracion/periodos',
    'title' => 'Periodos académicos',
    'subtitle' => 'Vigencia semestral del padrón y de las credenciales QR.',
    'icon' => 'calendar',
    'empty' => 'No hay periodos configurados',
    'help' => 'Define los periodos antes de habilitar el registro de propietarios.',
    'statuses' => ['PREPARADO', 'VIGENTE', 'CERRADO'],
    'columns' => [
    'name' => ['Periodo', 'text'],
    'starts_on' => ['Inicio', 'date'],
    'ends_on' => ['Fin', 'date'],
    'status' => ['Estado', 'status']
]
],
    'casetas' => [
    'key' => 'casetas',
    'view' => 'configuracion/casetas',
    'title' => 'Puntos de acceso',
    'subtitle' => 'Las dos casetas autorizadas para entradas y salidas en ESCOM.',
    'icon' => 'pin',
    'empty' => 'No hay puntos de acceso cargados',
    'help' => 'Los catálogos iniciales incluyen Eje Central y Avenida Wilfrido Massieu.',
    'columns' => [
    'name' => ['Punto de acceso', 'text'],
    'allow_entry' => ['Entrada', 'boolean'],
    'allow_exit' => ['Salida', 'boolean'],
    'active' => ['Habilitado', 'boolean']
]
]
];
