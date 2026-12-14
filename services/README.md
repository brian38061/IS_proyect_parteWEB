# Servicios compartidos de DevShark

El portal y Android usan la misma conexión PDO y las mismas tablas.

- Auth: login único y consulta de sesión con rol obtenido del servidor,
  sesiones Bearer revocables, contraseña temporal, solicitudes abiertas con
  INE/credencial y revisión administrativa. OwnerApproval incorpora al padrón,
  conserva auditoría y permite corregir el correo/restablecer contraseña.
- Configuration: instalador inicial, periodos sin solapamientos, padrón CSV
  con previsualización/confirmación, altas individuales y guardias.
- Motorcycles: registro con documentos, límite transaccional de dos,
  autorización administrativa y bajas que conservan historial.
- QR: credencial fija semestral, vigencia de padrón, renovación y revocación.
- Access: tickets por motocicleta, caseta, fotos, estado esperado, bloqueos,
  idempotencia, estancias, ocupación e indicadores del guardia.
- Evidence: validación MIME/tamaño, nombres aleatorios y almacenamiento privado.
  El portal descarga documentos después de autorizar al superadministrador.
- Incidents: registro del guardia, anomalías de validación y resolución web.
- Notifications: avisos persistentes del panel. Registro y recuperación no envían correos.
- Shared/Store: consultas PDO, transacciones y auditoría de operaciones.

La transacción de acceso no depende del proveedor de correo ni de push.
El envío push y la exportación XLSX/PDF siguen pendientes. El reporte CSV y
las consultas del portal ya utilizan los registros persistentes de la app.
