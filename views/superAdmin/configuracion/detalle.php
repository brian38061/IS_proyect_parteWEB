<section class="page-heading"><div><p class="eyebrow">ESCOM / ADMINISTRACIÓN</p><h1>Detalle de <?= e($kind) ?></h1><p class="page-description">Revisa la información y conserva el historial de los cambios.</p></div><a class="button" href="<?= e(route_url($section)) ?>">Volver al listado</a></section>
<div class="management-grid"><section class="panel form-panel"><h2>Información registrada</h2><dl class="detail-list">
<?php $labels=['plate'=>'Placa','brand'=>'Marca','model'=>'Modelo','color'=>'Color','status'=>'Estado','status_reason'=>'Motivo','full_name'=>'Nombre','email'=>'Correo','login_id'=>'Identificador','institutional_id'=>'Boleta / número de empleado','owner_review_status'=>'Revisión de cuenta','owner_review_reason'=>'Motivo de revisión','owner_reviewed_at'=>'Fecha de revisión','role'=>'Rol','incident_type'=>'Tipo','severity'=>'Severidad','description'=>'Descripción','resolution'=>'Resolución']; ?>
<?php foreach ($record as $key=>$value): if ($key==='id') continue; ?><div><dt><?= e($labels[$key] ?? $key) ?></dt><dd><?= e(in_array($key,['status','role','severity'],true) ? status_label((string)$value) : ($value ?: '—')) ?></dd></div><?php endforeach; ?></dl>
<h2>Documentos</h2><?php if (!$files): ?><p class="muted">No hay documentos asociados.</p><?php endif; ?>
<?php foreach ($files as $file): ?><p><a class="text-link" href="<?= e(route_url('documento-privado',['id'=>$file['id']])) ?>"><?= e($file['evidence_type']) ?> · <?= number_format($file['bytes']/1024) ?> KB <?= icon('download') ?></a></p><?php endforeach; ?></section>
<section class="panel form-panel">
<?php if ($kind==='usuario' && $record['role']==='PROPIETARIO'): ?>
<h2>Revisar solicitud de propietario</h2>
<p>Revisa los datos y descarga la INE y la credencial antes de aprobar. La aprobación incorpora al propietario al padrón del periodo vigente.</p>
<p><strong>Revisión actual: <?= e(status_label($record['owner_review_status'])) ?></strong></p>
<form method="post" action="<?= e(route_url('gestion-guardar')) ?>" class="management-form">
<?= csrf_field() ?>
<input type="hidden" name="accion" value="revisar-propietario">
<input type="hidden" name="id" value="<?= (int)$record['id'] ?>">
<label>Correo de acceso<input type="email" name="correo" value="<?= e($record['email']) ?>" maxlength="254" required><small>Puedes corregir un correo escrito por error. El propietario usará esta dirección al iniciar sesión.</small></label>
<label>Observaciones / motivo de rechazo<textarea name="motivo" maxlength="500" rows="3"><?= e($record['owner_review_reason']) ?></textarea></label>
<label class="checkbox-row"><input type="checkbox" name="documentos_revisados" value="1">Revisé la INE, la credencial institucional y los datos de la solicitud.</label>
<button class="button button-primary" name="decision" value="APPROVED">Aprobar cuenta</button>
<button class="button button-outline" name="decision" value="REJECTED">Rechazar solicitud</button>
</form>
<h2>Restablecer contraseña</h2>
<p>Después de comprobar la identidad, entrega la contraseña temporal al propietario por un medio acordado. Deberá cambiarla al entrar en la app.</p>
<form method="post" action="<?= e(route_url('gestion-guardar')) ?>" class="management-form">
<?= csrf_field() ?><input type="hidden" name="accion" value="restablecer-propietario"><input type="hidden" name="id" value="<?= (int)$record['id'] ?>">
<label>Contraseña temporal nueva<input type="password" name="password_nueva" minlength="12" maxlength="128" required autocomplete="new-password"></label>
<button class="button button-outline">Restablecer contraseña</button>
</form>
<?php endif; ?>
<h2>Actualizar estado</h2>
<?php if ($kind==='usuario' && (int)$record['id']===(int)\DevShark\Includes\Auth::user()['id']): ?><p class="muted">Esta es tu cuenta actual.</p>
<?php else: ?>
<form method="post" action="<?= e(route_url('gestion-guardar')) ?>" class="management-form">
<?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$record['id'] ?>">
<?php if ($kind==='incidencia'): ?><input type="hidden" name="accion" value="resolver-incidencia"><label>Resolución<textarea name="resolucion" maxlength="5000" required rows="5"></textarea></label><button class="button button-primary">Resolver incidencia</button>
<?php else: ?>
<input type="hidden" name="accion" value="<?= $kind==='motocicleta' ? 'estado-moto' : 'estado-usuario' ?>">
<label>Nuevo estado<select name="estado"><?php foreach (($kind==='motocicleta' ? ['APPROVED','REJECTED','SUSPENDED','INACTIVE'] : ['ACTIVE','SUSPENDED','REJECTED','INACTIVE']) as $state): ?><option value="<?= e($state) ?>"><?= e(status_label($state)) ?></option><?php endforeach; ?></select></label>
<label>Motivo<textarea name="motivo" maxlength="500" rows="4" required></textarea></label>
<button class="button button-primary">Guardar estado</button>
<?php endif; ?></form><?php endif; ?></section></div>
