# Instalar DevShark en cPanel

El portal y la aplicación única Android usan https://devshark.com.mx/ y la
misma API/PDO/MySQL. Android no almacena las credenciales MySQL.

## Actualización de un sitio que ya funciona

Sigue ACTUALIZACION_1_3.md: importa sólo la migración 002, actualiza el ZIP
web y el APK. Conserva la base y los archivos privados de configuración.

## Instalación nueva

1. En cPanel crea una base vacía y un usuario MySQL, o conserva los que ya
   creaste. Si olvidaste la contraseña, cambia la de ese usuario. Anota los
   nombres completos con sus prefijos y asígnale permisos sobre esa base.
2. Consulta la raíz del documento del dominio en cPanel. Normalmente es
   public_html. Extrae outputs/DevShark_Web_cPanel.zip directamente allí:
   index.php, setup.php, .htaccess, api/ y config/ deben quedar al mismo nivel.
3. Usa PHP 8.1+ con pdo_mysql, mbstring, openssl y fileinfo, y HTTPS válido.
   Conserva las directivas PHP de tu proveedor al integrar .htaccess.
4. Abre https://devshark.com.mx/setup.php. Introduce la clave local de
   outputs/CLAVE_INSTALACION.txt, host MySQL (normalmente localhost), nombre
   completo de base, usuario y contraseña. Crea tu administrador con una
   contraseña de al menos 12 caracteres. No necesitas correo remitente.
5. El instalador prepara las tablas, catálogos y ambas migraciones; genera
   la clave QR del hosting y guarda config/db.local.php. Después se cierra.
6. Si importaste previamente database/instalacion_cpanel.sql en una base
   vacía, el instalador reconoce las tablas y crea tu administrador.
7. Verifica https://devshark.com.mx/api/v1/health. El resultado esperado es:

    {"service":"DevShark","apiVersion":"v1","status":"ok","database":"connected"}

El ZIP incluye sólo el hash de la clave de instalación. La clave original
permanece en tu equipo. No incluye db.local.php, security.local.php, datos
de prueba ni documentos privados del entorno local.

## Preparar la operación

1. Entra al portal y crea/activa el semestre en Configuración → Gestión
   institucional. Sus fechas deben cubrir el día de operación.
2. Crea las cuentas de guardia desde ese mismo apartado.
3. Instala outputs/DevShark_1.3_Debug.apk.
4. El propietario envía su solicitud con datos, tipo de usuario, INE y
   credencial. La app muestra Cuenta en revisión. No exige padrón previo.
5. En Usuarios abre la solicitud, consulta los documentos, corrige el correo
   si hace falta y pulsa Aprobar cuenta después de marcar la revisión.
   El sistema lo incorpora al padrón del semestre automáticamente.
6. El propietario inicia sesión con los mismos datos y registra la moto
   con foto de moto, placa y tarjeta de circulación.
7. Revisa y aprueba la moto en el portal; se habilita el QR semestral.
8. El guardia entra en el mismo APK, cambia su contraseña temporal, elige
   caseta, escanea el QR, selecciona moto y confirma con fotos de entrada.
9. Comprueba Movimientos, Dentro de ESCOM, Incidencias, Reportes y Auditoría.

## Recuperación y mantenimiento

El administrador restablece la contraseña del propietario desde su detalle.
El propietario debe cambiar la contraseña temporal al iniciar sesión.
El registro y la recuperación no dependen de códigos por correo.

La cuenta superadministradora se utiliza en la web; propietario y guardia
entran desde un solo APK. El servidor comprueba rol, aprobación y estado en
cada petición. Cerrar sesión limpia el perfil y la caseta del teléfono.

Si health responde 404, revisa la raíz del dominio y api/v1/.htaccess.
Si responde MIGRATION_REQUIRED, aplica la migración indicada. Si responde
DATABASE_UNAVAILABLE, comprueba nombres completos, contraseña y permisos.
El detalle privado se registra en tmp/php-error.log.

Los APK entregados son de depuración. Firma de distribución, push y
exportaciones XLSX/PDF requieren configuración o implementación adicional.
