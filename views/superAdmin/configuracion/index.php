<section class="page-heading"><div><p class="eyebrow">ESCOM / ADMINISTRACIÓN</p><h1>Configuración</h1><p class="page-description">Catálogos que dan contexto al control de accesos.</p></div></section>
<div class="settings-grid">
    <?php foreach ([
        ['gestion-institucional', 'settings', 'Gestión institucional', 'Crear periodos, cargar el padrón y dar de alta al personal de seguridad.'],
        ['padron', 'book', 'Padrón institucional', 'Identidad y elegibilidad de estudiantes, profesores y trabajadores.'],
        ['periodos', 'calendar', 'Periodos académicos', 'Fechas de vigencia del padrón y de las credenciales semestrales.'],
        ['casetas', 'pin', 'Puntos de acceso', 'Eje Central y Avenida Wilfrido Massieu.'],
        ['auditoria', 'audit', 'Bitácora de auditoría', 'Consulta las acciones, responsables y resultados del sistema.'],
    ] as [$key, $glyph, $title, $description]): ?>
        <a class="panel settings-card" href="<?= e(route_url($key)) ?>"><span class="empty-icon"><?= icon($glyph) ?></span><h2><?= e($title) ?></h2><p><?= e($description) ?></p><span class="text-link">Consultar <?= icon('arrow') ?></span></a>
    <?php endforeach; ?>
</div>
