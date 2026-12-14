<main class="error-page">
    <img src="<?= e(asset('img/logo.svg')) ?>" alt="DevShark" width="56" height="56">
    <p class="eyebrow">DEVSHARK / <?= (int)$status ?></p><h1><?= e($title) ?></h1><p><?= e($message) ?></p>
    <a class="button button-primary" href="<?= e(route_url('login')) ?>">Volver al acceso <?= icon('arrow') ?></a>
</main>
