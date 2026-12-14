<main class="setup-page">
<a class="setup-brand" href="<?= e(route_url('login')) ?>"><img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="40" height="40"><strong>DevShark</strong></a>
<p class="eyebrow">INSTALACIÓN INICIAL</p><h1>Conecta tu sitio</h1>
<?php if ($locked): ?>
<p><?= $done ? 'La base y tu administrador quedaron configurados. Ya puedes entrar al portal y preparar el periodo y el padrón.' : 'La instalación está cerrada. Accede con tu cuenta de administración.' ?></p>
<a class="button button-primary" href="<?= e(route_url('login')) ?>">Ir al portal <?= icon('arrow') ?></a>
<?php else: ?>
<p>Usa los datos del usuario MySQL que creaste en cPanel. El instalador prepara las tablas de DevShark en esa base.</p>
<?php if ($error): ?><div class="form-alert" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" action="<?= e(url('setup.php')) ?>" class="setup-form" autocomplete="off">
<?= csrf_field() ?>
<label>Clave de instalación<input name="clave_instalacion" type="password" required autocomplete="off"><small>Está en el archivo CLAVE_INSTALACION.txt del paquete local.</small></label>
<fieldset><legend>Base de datos</legend>
<label>Servidor MySQL<input name="db_host" value="localhost" maxlength="200" required></label>
<label>Nombre completo de la base<input name="db_name" maxlength="64" required placeholder="prefijo_DevSharkMotos"></label>
<label>Usuario MySQL<input name="db_user" maxlength="80" required placeholder="prefijo_usuario"></label>
<label>Contraseña del usuario MySQL<input type="password" name="db_password" required autocomplete="new-password"></label>
</fieldset>
<fieldset><legend>Tu administrador del portal</legend>
<label>Nombre<input name="admin_name" maxlength="180" required></label>
<label>Identificador de acceso<input name="admin_login" maxlength="80" required></label>
<label>Contraseña nueva<input type="password" name="admin_password" minlength="12" maxlength="128" required autocomplete="new-password"></label>
<label>Repite la contraseña<input type="password" name="admin_confirm" minlength="12" maxlength="128" required autocomplete="new-password"></label>
</fieldset>
<p>Las solicitudes y la recuperación de acceso se atienden desde administración, sin códigos por correo.</p>
<button class="button button-primary" type="submit">Instalar y crear administrador <?= icon('arrow') ?></button>
</form><?php endif; ?></main>
