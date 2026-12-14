<section class="page-heading"><div><p class="eyebrow">ESCOM / CONFIGURACIÓN</p><h1>Gestión institucional</h1><p class="page-description">Prepara el periodo, el padrón y las cuentas del personal de seguridad.</p></div></section>
<div class="management-grid">
<section class="panel form-panel"><h2>Nuevo periodo académico</h2>
<form method="post" action="<?= e(route_url('gestion-guardar')) ?>" class="management-form">
<?= csrf_field() ?><input type="hidden" name="accion" value="crear-periodo">
<label>Nombre del periodo<input name="nombre" maxlength="60" required placeholder="Nombre del semestre"></label>
<label>Inicio<input type="date" name="inicio" required></label><label>Fin<input type="date" name="fin" required></label>
<label class="checkbox-row"><input type="checkbox" name="activar" value="1">Activar al guardar</label>
<button class="button button-primary">Guardar periodo</button></form>
<div class="period-list"><?php foreach ($periods as $period): ?>
<div><strong><?= e($period['name']) ?></strong><small><?= e($period['starts_on']) ?> — <?= e($period['ends_on']) ?> · <?= e(status_label($period['status'])) ?></small>
<form method="post" action="<?= e(route_url('gestion-guardar')) ?>"><?= csrf_field() ?><input type="hidden" name="accion" value="estado-periodo"><input type="hidden" name="id" value="<?= (int)$period['id'] ?>"><input type="hidden" name="estado" value="<?= $period['status']==='VIGENTE' ? 'CERRADO' : 'VIGENTE' ?>"><button class="button button-small"><?= $period['status']==='VIGENTE' ? 'Cerrar periodo' : 'Activar periodo' ?></button></form></div>
<?php endforeach; ?></div></section>
<section class="panel form-panel"><h2>Crear cuenta de guardia</h2><p class="muted">El guardia deberá cambiar su contraseña temporal al entrar en Android.</p>
<form method="post" action="<?= e(route_url('gestion-guardar')) ?>" class="management-form">
<?= csrf_field() ?><input type="hidden" name="accion" value="crear-guardia">
<label>Nombre completo<input name="nombre" maxlength="180" required></label>
<label>Número de empleado / identificador<input name="identificador" maxlength="80" required autocomplete="off"></label>
<label>Contraseña temporal<input type="password" name="password" minlength="12" maxlength="128" required autocomplete="new-password"></label>
<button class="button button-primary">Crear guardia</button></form></section>
<section class="panel form-panel"><h2>Alta individual en el padrón</h2><p class="muted">Esta elegibilidad permite que la persona registre su cuenta desde Android.</p>
<form method="post" action="<?= e(route_url('gestion-guardar')) ?>" class="management-form">
<?= csrf_field() ?><input type="hidden" name="accion" value="padron-individual"><input type="hidden" name="unidad" value="ESCOM">
<label>Tipo de usuario<select name="tipo_usuario"><option value="ESTUDIANTE">Estudiante</option><option value="PROFESOR">Profesor</option><option value="TRABAJADOR">Trabajador</option></select></label>
<label>Boleta / número de empleado<input name="identificador" maxlength="50" required></label>
<label>Nombre completo<input name="nombre_completo" maxlength="180" required></label>
<label>Correo institucional<input type="email" name="correo_institucional" maxlength="254"></label>
<label>Periodo<select name="periodo" required><option value="">Selecciona un periodo</option><?php foreach ($periods as $period): ?><option><?= e($period['name']) ?></option><?php endforeach; ?></select></label>
<label>Elegibilidad<select name="vigente"><option value="1">Vigente</option><option value="0">No vigente</option></select></label>
<button class="button button-primary">Guardar registro</button></form></section>
<section class="panel form-panel"><h2>Importar padrón CSV</h2><p class="muted">Archivo UTF-8, máximo 500 filas. Se revisa antes de guardar.</p>
<p class="muted">Cabeceras: unidad, tipo_usuario, identificador, nombre_completo, correo_institucional, periodo, vigente.</p>
<form method="post" enctype="multipart/form-data" action="<?= e(route_url('gestion-guardar')) ?>" class="management-form">
<?= csrf_field() ?><input type="hidden" name="accion" value="padron-previsualizar">
<label>Archivo del padrón<input type="file" name="padron" accept=".csv,text/csv" required></label>
<button class="button button-outline">Revisar archivo</button></form>
<?php if ($preview): ?><div class="import-preview"><h3><?= count($preview) ?> registros preparados</h3><ul><?php foreach (array_slice($preview,0,15) as $row): ?><li><?= e($row[3]) ?> · <?= e($row[4]) ?></li><?php endforeach; ?></ul>
<form method="post" action="<?= e(route_url('gestion-guardar')) ?>"><?= csrf_field() ?><input type="hidden" name="accion" value="padron-confirmar"><button class="button button-primary">Confirmar importación</button></form></div><?php endif; ?>
</section></div>
