# API DevShark v1

Entrada PHP: api/v1/index.php. Apache reescribe las rutas mediante el .htaccess
de esta carpeta. La aplicación única Android usa https://devshark.com.mx/ como
base y rutas relativas api/v1/....

Los éxitos devuelven los objetos o listas que esperan los DTO de Retrofit.
Los errores devuelven {"error":"mensaje","code":"CODIGO","requestId":"..."}.
Las rutas de sesión usan Authorization: Bearer <token opaco>; MySQL conserva
sólo su SHA-256 y verifica rol, estado, vigencia y revocación por petición.
Los formularios del portal usan su propia cookie HttpOnly y CSRF.

| Método | Ruta relativa a /api/v1/ | Uso |
| --- | --- | --- |
| GET | health | Verificar conexión y migración |
| POST | auth/login | Acceso común: login (correo o número de empleado), password |
| GET | auth/session | Perfil y rol actual de la sesión Android |
| POST | auth/change-password | Contraseña temporal: passwordActual, passwordNueva |
| POST | auth/logout | Revocar sesión Android actual |
| POST | user/auth/login | Compatibilidad con clientes anteriores: correo, password |
| POST | user/auth/registro | Multipart: nombre, boleta, tipoUsuario, correo, password, avisoAceptado=1, ine, credencial |
| GET | user/perfil | Perfil y vigencia de padrón |
| GET | user/motos | Motos de la cuenta |
| POST | user/moto | Multipart: placa, marca, modelo, color, foto, fotoPlaca, tarjeta |
| DELETE | user/moto/{id} | Baja lógica de moto propia; bloqueada con estancia abierta |
| GET | user/qr | Credencial fija durante el periodo vigente |
| GET | user/historial | Eventos personales de entrada/salida |
| POST | guard/validar | token QR, caseta; devuelve tickets por motocicleta |
| POST | guard/acceso | Multipart: scanId, caseta, motoId, fotos de entrada; Idempotency-Key obligatorio |
| POST | guard/incidencia | tipo, descripcion, caseta, placa opcional |
| GET | guard/resumen-hoy?caseta=... | Conteos oficiales del día en Ciudad de México |

auth/login devuelve token, userId, role (PROPIETARIO o GUARDIA), nombre, correo,
loginId, changePassword y estadoMoto. auth/session devuelve el mismo perfil sin
emitir otro token. Android valida esta respuesta antes de abrir las vistas.
El campo role enviado por el cliente no determina permisos. Las cuentas web
reciben 403 WEB_ACCOUNT. Los nombres anteriores numEmpleado/correo siguen
admitidos en auth/login para facilitar la actualización.

Casetas compatibles con Android: Caseta Eje Central y Caseta Wilfrido Massieu.
Se resuelven a los dos registros autorizados de ESCOM.

## Solicitudes y revisión

registro acepta ESTUDIANTE, PROFESOR o TRABAJADOR, conserva los documentos y
devuelve 201 con userId, estadoCuenta=EN_REVISION, aprobacionRequerida=true y
verificacionRequerida=false, sin token. No exige padrón previo ni periodo
vigente para enviar una solicitud.

El login de una solicitud pendiente/rechazada devuelve 403 con
ACCOUNT_PENDING_REVIEW/ACCOUNT_REVIEW_REJECTED, estadoCuenta y motivoRevision.
Sólo el superadministrador autenticado con CSRF aprueba o rechaza desde la
web; la API ignora los campos de rol/aprobación que envía el cliente.
La aprobación exige INE, credencial, confirmación documental y periodo vigente,
y crea o actualiza el padrón del semestre. Cambiar status a ACTIVE no aprueba.

Los antiguos endpoints de verificación y recuperación por correo devuelven
410 EMAIL_FLOW_REMOVED. La recuperación es administrativa, revoca tokens y
exige cambiar la contraseña temporal. auth/session y auth/logout siguen
disponibles durante el cambio obligatorio de contraseña.

## Confirmación de movimientos

validar emite un ticket de 120 segundos por moto autorizada y fija la acción
ENTRY/EXIT y la estancia esperada. El estado se determina por motocicleta.
Un titular puede tener una moto dentro y otra fuera; la app permite seleccionar.

acceso exige el ticket del mismo guardia/caseta/moto y una clave de idempotencia.
La entrada requiere fotoMoto y fotoPlaca JPG/PNG. Se bloquean usuario, vehículo
y ocupación, se verifica de nuevo la autorización y se guarda estancia,
ocupación, auditoría, aviso y resultado de la solicitud en una transacción.
Los otros tickets pendientes de esa moto se invalidan al confirmar.
Una repetición con la misma clave y contenido devuelve el resultado original;
una clave con otro contenido o un ticket obsoleto da 409 y no ejecuta otra acción.

El QR semestral permanece fijo. Es distinto del token de sesión y del ticket
de confirmación. Se deriva con HMAC de una clave privada del servidor y MySQL
conserva su hash. Su validez siempre se consulta en el backend.
