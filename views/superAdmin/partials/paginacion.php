<?php
$first = $result['total'] ? ($result['page'] - 1) * $result['perPage'] + 1 : 0;
$last = min($result['page'] * $result['perPage'], $result['total']);
$pages = max(1, (int)ceil($result['total'] / $result['perPage']));
?>
<div class="pagination-bar">
    <span><?= is_preview() ? 'Sin datos en la vista previa' : 'Mostrando ' . $first . '–' . $last . ' de ' . $result['total'] . ' registros' ?></span>
    <nav class="pagination" aria-label="Páginas del listado">
        <?php if ($result['page'] > 1): ?><a class="button button-small" href="<?= e(route_url($section, array_replace($filters, ['p' => $result['page'] - 1]))) ?>">Anterior</a><?php endif; ?>
        <span>Página <?= $result['page'] ?> de <?= $pages ?></span>
        <?php if ($result['page'] < $pages): ?><a class="button button-small" href="<?= e(route_url($section, array_replace($filters, ['p' => $result['page'] + 1]))) ?>">Siguiente</a><?php endif; ?>
    </nav>
</div>
