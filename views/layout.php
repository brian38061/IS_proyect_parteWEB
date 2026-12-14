<?php
$user = \DevShark\Includes\Auth::user();
$pageCss = $pageCss ?? [];
$pageJs = $pageJs ?? [];
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title><?= e($pageTitle ?? 'Panel') ?> · DevShark</title>
    <link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/sidebar.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/topbar.css')) ?>">
    <?php foreach ($pageCss as $file): ?>
        <link rel="stylesheet" href="<?= e(asset($file)) ?>">
    <?php endforeach; ?>
    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
    <?php foreach ($pageJs as $file): ?>
        <script src="<?= e(asset($file)) ?>" defer></script>
    <?php endforeach; ?>
</head>
<body>
<a class="skip-link" href="#main-content">Saltar al contenido</a>
<div class="app-shell">
    <?php require __DIR__ . '/superAdmin/partials/sidebar.php'; ?>
    <button class="sidebar-overlay" type="button" aria-label="Cerrar menú" data-close-sidebar></button>
    <div class="app-main">
        <?php require __DIR__ . '/superAdmin/partials/topbar.php'; ?>
        <main class="content" id="main-content" tabindex="-1">
            <?php if (is_preview()): ?>
                <div class="preview-banner" role="status">
                    <?= icon('eye') ?>
                    <span><strong>Vista previa local</strong> · Las pantallas muestran su estructura, sin datos de operación.</span>
                    <a href="<?= e(route_url('login')) ?>">Ir al acceso <?= icon('arrow') ?></a>
                </div>
            <?php endif; ?>
            <?php foreach (['success','error'] as $flashType): if ($message=flash($flashType)): ?><div class="flash-message flash-<?= e($flashType) ?>" role="status"><?= e($message) ?></div><?php endif; endforeach; ?>
            <?= $content ?>
            <footer class="page-footer">
                <span>DevShark <span class="footer-dot">/</span> Seguridad sin compromisos</span>
                <span>ESCOM · Instituto Politécnico Nacional</span>
            </footer>
        </main>
    </div>
</div>
</body>
</html>
