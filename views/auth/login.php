<main class="auth-shell">
    <section class="auth-story">
        <a class="auth-brand" href="<?= e(route_url('login')) ?>"><img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="46" height="46"><span>DevShark</span></a>
        <div class="auth-story-content">
            <p class="eyebrow">ESCOM · CAMPUS ZACATENCO</p>
            <h1>Seguridad en<br>cada acceso.</h1>
            <p>El control de motocicletas de nuestra comunidad, en un solo lugar.</p>
            <div class="auth-illustration" aria-hidden="true"><?= icon('shield') ?><span>IDENTIDAD · CONTROL · TRAZABILIDAD</span></div>
        </div>
        <span class="auth-story-footer">Seguridad sin compromisos.</span>
    </section>
    <section class="auth-form-side">
        <div class="auth-form-container">
            <span class="auth-kicker"><?= icon('shield') ?> PANEL DE ADMINISTRACIÓN</span>
            <h2>Bienvenido de nuevo</h2>
            <p class="auth-intro">Ingresa con tu cuenta de superadministrador.</p>
            <?php if ($error = flash('error')): ?><div class="form-alert" role="alert"><?= e($error) ?></div><?php endif; ?>
            <form method="post" action="<?= e(route_url('do_login')) ?>" class="login-form">
                <?= csrf_field() ?>
                <label for="login">Identificador de acceso</label>
                <input id="login" name="login" type="text" autocomplete="username" placeholder="Tu identificador" maxlength="80" required>
                <label for="password">Contraseña</label>
                <div class="password-field"><input id="password" name="password" type="password" autocomplete="current-password" placeholder="Ingresa tu contraseña" required><button type="button" class="icon-button" data-toggle-password aria-controls="password" aria-label="Mostrar contraseña" aria-pressed="false"><?= icon('eye') ?></button></div>
                <button class="button button-primary login-submit" type="submit">Iniciar sesión <?= icon('arrow') ?></button>
            </form>
            <p class="auth-access-note"><?= icon('shield') ?>Acceso exclusivo para administración de ESCOM.</p>
            <?php if (config('allow_preview') && is_local_request()): ?>
                <a class="preview-link" href="<?= e(route_url('dashboard', ['preview' => '1'])) ?>"><?= icon('eye') ?>Explorar vista previa local <?= icon('arrow') ?></a>
            <?php endif; ?>
        </div>
        <footer class="auth-footer">DevShark · Instituto Politécnico Nacional</footer>
    </section>
</main>
