# Actualizar DevShark a 1.3: aprobación administrativa

La web y el APK 1.3 deben actualizarse juntos. Se conserva el paquete Android
com.brian.is_project_v100, con versión 1.3 (código 4).

## Instalación existente en cPanel

1. Selecciona tu base actual en phpMyAdmin. Exporta un respaldo antes de actualizar.
2. Importa UNA VEZ database/migrations/002_manual_owner_approval.sql.
   Las tablas de la versión anterior deben existir. Este archivo no sustituye
   la base ni elimina cuentas, documentos, motos o movimientos.
3. Sube y extrae outputs/DevShark_Web_cPanel.zip en la raíz del dominio.
   Conserva config/db.local.php, config/security.local.php y config/setup.completed.
   El ZIP excluye estas configuraciones. No vuelvas a ejecutar el instalador.
4. Abre https://devshark.com.mx/api/v1/health: debe indicar database=connected.
5. Instala outputs/DevShark_1.3_Debug.apk sobre la app 1.2.

No importes instalacion_cpanel.sql sobre la instalación existente: ese archivo
completo sirve exclusivamente para una base vacía. No borres la base.

## Revisar las solicitudes

El propietario envía nombre, boleta/número de empleado, tipo de usuario, correo,
contraseña, INE y credencial desde Android. No necesita padrón previo ni un
código por correo. La cuenta queda PENDING y no recibe un token de sesión.

Entra al portal como superadministrador y abre Usuarios. La columna Revisión
de cuenta muestra las pendientes. Abre el detalle de la persona y descarga
sus documentos. En Revisar solicitud de propietario:

- Corrige el Correo de acceso si se escribió mal.
- Escribe observaciones o el motivo de rechazo.
- Marca que revisaste INE, credencial y datos.
- Pulsa Aprobar cuenta o Rechazar solicitud.

Para aprobar debe existir un periodo vigente que cubra el día actual. La
aprobación crea o actualiza el padrón de ese periodo automáticamente.
Activar la cuenta en Actualizar estado no sustituye esta revisión.

## Cuentas anteriores

Todas las cuentas de propietario existentes pasan a revisión pendiente,
incluidas las que antes confirmaron correo. Conservan su ID y documentos.
Por ejemplo, el usuario 3 existente se revisa desde Usuarios; no se recrea.
No se cambian ni aprueban cuentas particulares automáticamente.
Los códigos antiguos caducan y los tokens anteriores de propietarios se revocan.
Las cuentas de superadministrador y guardia conservan su acceso.

Cuando apruebes al propietario, inicia sesión con su correo y contraseña.
Podrá registrar sus motos y ver perfil e historial. Cada moto conserva su
propia revisión documental antes de habilitar el QR y los accesos.

## Recuperar acceso

Desde el detalle del propietario, el administrador puede establecer una
contraseña temporal después de comprobar su identidad. El usuario debe
cambiarla al entrar; los tokens anteriores se revocan. No se envían correos.

## Validación

Pruebas HTTP/MariaDB: solicitud sin padrón, documentos obligatorios, rechazo
de autoaprobación y aprobación anónima, corrección de correo, rechazo y
aprobación real, incorporación al padrón y recuperación administrativa.
La migración se probó sobre cuentas anteriores y conserva IDs y documentos.
Los endpoints antiguos de códigos devuelven 410 EMAIL_FLOW_REMOVED.
El APK compila y pasan las seis pruebas de sesión/navegación por rol.
La instalación en el hosting y las pruebas con teléfono requieren aplicar
los archivos de esta entrega.
