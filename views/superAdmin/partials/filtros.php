<form class="filters" action="<?= e(url('index.php')) ?>" method="get" data-filters>
    <input type="hidden" name="page" value="<?= e($section) ?>">
    <?php if (is_preview()): ?><input type="hidden" name="preview" value="1"><?php endif; ?>
    <label class="search-field"><span class="sr-only">Buscar en <?= e($module['title']) ?></span>
        <?= icon('search') ?><input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Buscar en <?= e(mb_strtolower($module['title'])) ?>…" maxlength="120">
    </label>
    <?php if (!empty($module['statuses'])): ?>
        <label class="filter-field"><span class="sr-only">Estado</span><select name="status"><option value="">Todos los estados</option>
            <?php foreach ($module['statuses'] as $status): ?><option value="<?= e($status) ?>"<?= $filters['status'] === $status ? ' selected' : '' ?>><?= e(status_label($status)) ?></option><?php endforeach; ?>
        </select></label>
    <?php endif; ?>
    <?php if (!empty($module['points'])): ?>
        <label class="filter-field"><span class="sr-only">Caseta de entrada</span><select name="point">
            <option value="">Todas las casetas de entrada</option>
            <option value="1"<?= $filters['point'] === '1' ? ' selected' : '' ?>>Eje Central</option>
            <option value="2"<?= $filters['point'] === '2' ? ' selected' : '' ?>>Av. Wilfrido Massieu</option>
        </select></label>
    <?php endif; ?>
    <?php if (!empty($module['dates'])): ?>
        <label class="date-field"><span>Desde</span><input type="date" name="from" value="<?= e($filters['from']) ?>"></label>
        <label class="date-field"><span>Hasta</span><input type="date" name="to" value="<?= e($filters['to']) ?>"></label>
    <?php endif; ?>
    <button class="button button-outline" type="submit">Filtrar</button>
    <a class="icon-button clear-filters" href="<?= e(route_url($section)) ?>" aria-label="Limpiar filtros">↺</a>
</form>
