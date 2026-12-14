# Arquitectura de la integración

El patrón principal conserva index.php?page=..., carpetas controllers/models/views,
includes/config y CSS/JS por módulo, como FieldService. services concentra reglas
comunes y api/v1 traduce los DTO de Retrofit al mismo dominio y persistencia.

## Canales

La web autoriza SUPERADMINISTRADOR mediante sesión PHP HttpOnly, caducidad,
estado por petición y CSRF en cambios. Android sólo admite GUARDIA y PROPIETARIO:
token opaco aleatorio, hash en auth_sessions, vigencia y revocación en servidor.
Una sola aplicación y un solo login llaman POST auth/login con login y password.
El servidor obtiene role desde users/roles; no acepta un rol elegido por el cliente.
GET auth/session valida el token y devuelve el perfil y rol actuales al abrir la app.
Android activa OwnerPortal o GuardPortal y descarta los ViewModel al cambiar de
cuenta. La cuenta con contraseña temporal sólo puede consultar su sesión,
cambiar la contraseña o salir. El superadministrador utiliza el portal web.

Los errores API son JSON; no se exponen excepciones SQL ni rutas privadas.
La web/API pública requiere HTTPS. La vista previa GET sólo existe en localhost
y no concede una sesión real ni acceso a documentos.

## Persistencia y consistencia

Los 24 registros de tablas iniciales se amplían con la migración móvil:
email_verification_requests, api_rate_limits y schema_migrations; se agregan
cambio de contraseña temporal, aceptación de privacidad, email único y respuesta
de idempotencia persistida.

El alta guarda los datos declarados y los documentos sin exigir padrón previo.
La migración 002 agrega institutional_id y estado/motivo/autor/fecha de revisión.
Todas las solicitudes nuevas y los propietarios anteriores quedan pendientes.
El administrador consulta los documentos y confirma la revisión para aprobar;
la aprobación incorpora al titular al padrón del periodo vigente. La cuenta
no recibe una sesión operativa antes de aprobarse y el control se repite por
petición y al validar el QR. Los códigos anteriores quedan inutilizables.
La recuperación se resuelve en el portal y exige cambiar una contraseña temporal.

El cupo de dos motos cuenta PENDING, APPROVED y SUSPENDED bajo bloqueo del titular.
Las asociaciones y las estancias conservan historia al cambiar estados.

El QR usa HMAC con una clave privada del servidor y una fila semestral; sólo
se guarda el hash del identificador. El puntero current_qr permite revocar y
renovar sin perder historia. Mostrar un QR no elimina el riesgo de una copia;
la operación sigue exigiendo verificación del guardia y autorización en línea.

La validación emite un ticket por moto y fija la acción/estancia esperada.
La confirmación bloquea guardia, propietario, moto y ocupación. Guarda
estancia, ocupación, fotos, auditoría, avisos y resultado idempotente en una
misma transacción. Los otros tickets pendientes de la moto quedan invalidados.
La misma solicitud puede recuperarse sin convertir un reintento en otra acción.

## Documentos y despliegue

Los archivos privados se validan por contenido y tamaño, se renombran al azar
y se asocian a un solo objeto. Las descargas del portal exigen superadministrador
y quedan auditadas. El APK y el ZIP no contienen contraseñas de cPanel.
El ZIP incluye sólo el hash de la clave inicial, y el instalador crea su propia
clave de QR en el hosting. Las actualizaciones conservan los archivos *.local.php.

## Cobertura y límites

Se conectaron los flujos de propietario y guardia en una sola app Android y las gestiones
web necesarias para operarlos. La interfaz de registro móvil actual utiliza
correo; un flujo de trabajador sin correo requiere ampliar esa interfaz.
Push y XLSX/PDF requieren implementación adicional. La entrega incluye APK de
depuración, no una firma de distribución. Ver INSTALACION_CPANEL.md y api/README.md.
