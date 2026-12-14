<aside class="sidebar" id="sidebar" aria-label="Navegación principal">
    <a class="brand" href="<?= e(route_url('dashboard')) ?>" aria-label="DevShark, inicio">
        <img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="38" height="38">
        <span>DevShark<small>CONTROL DE ACCESOS</small></span>
    </a>
    <div class="workspace-label"><span class="workspace-emblem">E</span><span>ESCOM<small>Campus Zacatenco</small></span><?= icon('shield') ?></div>
    <nav class="sidebar-nav">
        <?php foreach (require DEVSHARK_ROOT . '/includes/menu.php' as $group => $links): ?>
            <div class="nav-group">
                <p class="nav-caption"><?= e($group) ?></p>
                <?php foreach ($links as [$key, $label, $glyph]): ?>
                    <a class="nav-link<?= ($section ?? '') === $key ? ' is-active' : '' ?>"
                       href="<?= e(route_url($key)) ?>"<?= ($section ?? '') === $key ? ' aria-current="page"' : '' ?>>
                        <?= icon($glyph) ?><span><?= e($label) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-bottom">
        <div class="sidebar-note"><?= icon('shield') ?><span>Un acceso seguro.<br>Una comunidad protegida.</span></div>
        <?php if (!is_preview()): ?>
            <form method="post" action="<?= e(route_url('logout')) ?>">
                <?= csrf_field() ?>
                <button class="logout-button" type="submit"><?= icon('logout') ?>Cerrar sesión</button>
            </form>
        <?php else: ?>
            <a class="logout-button" href="<?= e(route_url('login')) ?>"><?= icon('logout') ?>Salir de vista previa</a>
        <?php endif; ?>
    </div>
</aside>
