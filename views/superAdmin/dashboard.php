<section class="page-heading">
    <div><p class="eyebrow">CONTROL DE ACCESOS · ESCOM</p><h1>Todo bajo control.</h1><p class="page-description">Una vista general de la actividad de motocicletas en el campus.</p></div>
    <div class="date-chip"><?= icon('calendar') ?><span><?= e(date('d / m / Y')) ?></span></div>
</section>
<div class="dashboard-context">
    <span><span class="status-dot<?= is_preview() ? ' is-neutral' : '' ?>"></span><?= is_preview() ? 'Vista previa del panel' : 'Consulta a base de datos' ?></span>
    <span>Periodo <?= e($summary['period'] ?? 'sin configurar') ?></span>
    <span>Zona horaria: Ciudad de México</span>
</div>
<section class="stats-grid" aria-label="Indicadores operativos">
    <?php
    $cards = [
        ['inside', 'Motocicletas dentro', 'inside', 'Estancias abiertas', 'dentro', 'teal'],
        ['entries', 'Entradas de hoy', 'arrows', 'Desde las 00:00 h', 'movimientos', 'blue'],
        ['exits', 'Salidas de hoy', 'logout', 'Desde las 00:00 h', 'movimientos', 'violet'],
        ['incidents', 'Incidencias abiertas', 'alert', 'Pendientes de atención', 'incidencias', 'amber'],
    ];
    foreach ($cards as [$key, $label, $glyph, $caption, $link, $tone]): ?>
        <a class="stat-card stat-<?= e($tone) ?>" href="<?= e(route_url($link)) ?>">
            <div class="stat-top"><span><?= e($label) ?></span><span class="stat-icon"><?= icon($glyph) ?></span></div>
            <strong class="stat-value"><?= $summary[$key] === null ? '—' : number_format($summary[$key]) ?></strong>
            <div class="stat-bottom"><span><?= e($caption) ?></span><?= icon('arrow') ?></div>
        </a>
    <?php endforeach; ?>
</section>
<div class="dashboard-grid">
    <section class="panel recent-panel">
        <div class="panel-heading"><div><h2>Actividad reciente</h2><p>Últimas estancias registradas</p></div><a class="text-link" href="<?= e(route_url('movimientos')) ?>">Ver movimientos <?= icon('arrow') ?></a></div>
        <?php if (!$summary['recent']): ?>
            <div class="empty-state dashboard-empty"><span class="empty-icon"><?= icon('arrows') ?></span><h3><?= is_preview() ? 'La actividad empieza aquí' : 'Aún no hay actividad' ?></h3><p>Las entradas y salidas aparecerán en este espacio<br>con su placa, propietario y caseta.</p></div>
        <?php else: ?>
            <div class="table-scroll"><table><thead><tr><th>Motocicleta / propietario</th><th>Entrada</th><th>Estado</th></tr></thead><tbody>
            <?php foreach ($summary['recent'] as $row): ?>
                <tr><td><strong class="mono"><?= e($row['plate']) ?></strong><small class="cell-secondary"><?= e($row['full_name']) ?></small></td><td><?= e(display_date($row['entered_at'], 'H:i')) ?><small class="cell-secondary"><?= e($row['point']) ?></small></td><td><span class="badge badge-<?= e(strtolower($row['status'])) ?>"><?= $row['status'] === 'OPEN' ? 'Dentro' : 'Fuera' ?></span></td></tr>
            <?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
        <div class="panel-footnote"><?= icon('clock') ?>Consulta al abrir la página · <button type="button" class="text-button" data-refresh>Actualizar</button></div>
    </section>
    <section class="panel access-panel">
        <div class="panel-heading"><div><h2>Puntos de acceso</h2><p>Campus Zacatenco</p></div><?= icon('pin') ?></div>
        <?php $points = $summary['points'] ?: [['name' => 'Eje Central', 'inside_count' => null, 'active' => null], ['name' => 'Av. Wilfrido Massieu', 'inside_count' => null, 'active' => null]]; ?>
        <div class="access-list">
            <?php foreach ($points as $index => $point): ?>
                <div class="access-point">
                    <div class="point-number"><?= str_pad((string)($index + 1), 2, '0', STR_PAD_LEFT) ?></div>
                    <div class="point-info"><strong><?= e($point['name']) ?></strong><span><?= $point['active'] === null ? 'Sin datos de operación' : ($point['active'] ? 'Punto habilitado' : 'Punto deshabilitado') ?></span></div>
                    <span class="point-count"><?= $point['inside_count'] === null ? '—' : (int)$point['inside_count'] ?><small>dentro*</small></span>
                </div>
            <?php endforeach; ?>
        </div>
        <p class="access-note">* Agrupadas por su caseta de entrada.</p>
        <a class="panel-link" href="<?= e(route_url('casetas')) ?>">Consultar puntos de acceso <?= icon('arrow') ?></a>
    </section>
</div>
<section class="quick-section">
    <div class="section-heading"><h2>Tu espacio de administración</h2><span>Accesos directos</span></div>
    <div class="quick-grid">
        <?php foreach ([
            ['motocicletas', 'bike', 'Revisión de motocicletas', 'Consulta solicitudes y autorizaciones.'],
            ['padron', 'book', 'Padrón institucional', 'Consulta la elegibilidad de la comunidad.'],
            ['reportes', 'chart', 'Reportes de actividad', 'Filtra y exporta los movimientos.'],
        ] as [$key, $glyph, $title, $text]): ?>
            <a class="quick-card" href="<?= e(route_url($key)) ?>"><span class="quick-icon"><?= icon($glyph) ?></span><div><h3><?= e($title) ?></h3><p><?= e($text) ?></p></div><?= icon('arrow') ?></a>
        <?php endforeach; ?>
    </div>
</section>
