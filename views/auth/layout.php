<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? $title ?? 'Acceso') ?> · DevShark</title>
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('img/favicon.svg')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/auth.css')) ?>">
    <script src="<?= e(asset('js/auth/login.js')) ?>" defer></script>
</head>
<body class="auth-body"><?= $content ?></body>
</html>
