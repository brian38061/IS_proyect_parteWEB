<section class="page-heading">
    <div><p class="eyebrow">ESCOM / ADMINISTRACIÓN</p><h1><?= e($module['title']) ?></h1><p class="page-description"><?= e($module['subtitle']) ?></p></div>
    <?php if (!is_preview() && in_array($section,['usuarios','padron','periodos'],true)): ?><a class="button button-primary" href="<?= e(route_url('gestion-institucional')) ?>">Gestionar registros</a><?php endif; ?>
    <?php if (($section ?? '') === 'reportes' && !is_preview()): ?>
        <a class="button button-primary" href="<?= e(route_url('reportes-csv', array_filter($filters, static fn($v) => $v !== ''))) ?>"><?= icon('download') ?>Exportar CSV</a>
    <?php endif; ?>
</section>
<section class="panel">
    <div class="panel-heading">
        <h2><?= e($module['title']) ?><span class="count-pill"><?= is_preview() ? '—' : number_format($result['total']) ?></span></h2>
        <span class="muted"><?= is_preview() ? 'Vista previa' : 'Registros en MySQL' ?></span>
    </div>
    <?php require __DIR__ . '/filtros.php'; ?>
    <?php if (!$result['rows']): ?>
        <div class="empty-state">
            <span class="empty-icon"><?= icon($module['icon']) ?></span>
            <h3><?= e($filters['q'] || $filters['status'] || $filters['from'] || $filters['to'] || $filters['point'] ? 'No se encontraron resultados' : $module['empty']) ?></h3>
            <p><?= e(is_preview() ? 'Aquí se mostrarán los registros cuando conectes la base de datos de DevShark.' : $module['help']) ?></p>
            <?php if ($filters['q'] || $filters['status'] || $filters['from'] || $filters['to'] || $filters['point']): ?>
                <a class="text-link" href="<?= e(route_url($section)) ?>">Limpiar filtros <?= icon('arrow') ?></a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-scroll" role="region" aria-label="<?= e($module['title']) ?>" tabindex="0">
            <table><thead><tr>
                <?php foreach ($module['columns'] as [$label]): ?><th scope="col"><?= e($label) ?></th><?php endforeach; ?>
                <?php if (in_array($section,['usuarios','motocicletas','incidencias','notificaciones'],true)): ?><th scope="col">Acciones</th><?php endif; ?>
            </tr></thead><tbody>
                <?php foreach ($result['rows'] as $row): ?>
                    <tr><?php foreach ($module['columns'] as $key => [$label, $type]): $value = $row[$key] ?? null; ?>
                        <td<?php if ($type === 'mono'): ?> class="mono"<?php endif; ?>>
                            <?php if ($type === 'status'): ?><span class="badge badge-<?= e(strtolower((string)$value)) ?>"><?= e(status_label((string)$value)) ?></span>
                            <?php elseif ($type === 'datetime'): ?><?= e(display_date($value)) ?>
                            <?php elseif ($type === 'date'): ?><?= e($value ? (new DateTimeImmutable($value))->format('d/m/Y') : '—') ?>
                            <?php elseif ($type === 'boolean'): ?><span class="badge <?= $value ? 'badge-active' : 'badge-inactive' ?>"><?= $value ? 'Sí' : 'No' ?></span>
                            <?php elseif ($type === 'label'): ?><?= e(status_label((string)$value)) ?>
                            <?php else: ?><?= e($value ?: '—') ?><?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <?php if (in_array($section,['usuarios','motocicletas','incidencias'],true)): ?><td><a class="text-link" href="<?= e(route_url('registro-detalle',['tipo'=>['usuarios'=>'usuario','motocicletas'=>'motocicleta','incidencias'=>'incidencia'][$section],'id'=>$row['id']])) ?>">Revisar</a></td>
                    <?php elseif ($section==='notificaciones'): ?><td><form method="post" action="<?= e(route_url('gestion-guardar')) ?>"><?= csrf_field() ?><input type="hidden" name="accion" value="leer-notificacion"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button class="button button-small">Marcar leída</button></form></td><?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody></table>
        </div>
    <?php endif; ?>
    <?php require __DIR__ . '/paginacion.php'; ?>
</section>
