<header class="topbar">
    <div class="topbar-left">
        <button class="icon-button mobile-toggle" type="button" data-toggle-sidebar aria-controls="sidebar" aria-expanded="false" aria-label="Abrir menú"><?= icon('menu') ?></button>
        <span class="breadcrumb">Panel de administración <span>/</span> <strong><?= e($pageTitle ?? '') ?></strong></span>
    </div>
    <div class="topbar-right">
        <span class="topbar-campus"><?= icon('pin') ?> ESCOM, Zacatenco</span>
        <a class="icon-button" href="<?= e(route_url('notificaciones')) ?>" aria-label="Ver notificaciones"><?= icon('bell') ?></a>
        <div class="user-chip"><span class="avatar"><?= is_preview() ? 'VP' : e(mb_strtoupper(mb_substr($user['full_name'] ?? 'A', 0, 1))) ?></span>
            <span><strong><?= e($user['full_name'] ?? '') ?></strong><small>Superadministrador</small></span>
        </div>
    </div>
</header>
