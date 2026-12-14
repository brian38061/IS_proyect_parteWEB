# DevShark: una aplicación con vistas por rol

Instala outputs/DevShark_1.3_Debug.apk. El paquete es com.brian.is_project_v100,
versión 1.3 (código 4). App/src/main contiene ambos conjuntos de pantallas;
se retiraron los sabores user y guard y sus actividades de inicio separadas.

El login pide correo o número de empleado y contraseña. POST /api/v1/auth/login
valida las credenciales y consulta el rol en MySQL. Android no muestra un
selector de rol ni decide los permisos con un dato introducido por el usuario.

| Cuenta | Vistas que abre la aplicación |
| --- | --- |
| PROPIETARIO | Registro de moto si no tiene ninguna; motos/estado, QR, perfil e historial |
| GUARDIA | Cambio obligatorio de contraseña temporal; caseta, menú, escáner, validación, evidencias e incidencias |
| SUPERADMINISTRADOR | Accede por el portal web; la app indica que utilice ese canal |

Crear cuenta envía datos, tipo de usuario, INE y credencial para revisión.
No exige padrón previo ni pide códigos de correo. La solicitud pendiente no
puede iniciar sesión. El administrador aprueba desde Usuarios y el propietario
continúa con el registro de moto. Rechazos muestran el motivo de administración.
Las cuentas de guardia se crean desde el portal. La recuperación de contraseña
también se atiende allí y exige cambiar la contraseña temporal al entrar.

Al abrir de nuevo Android, GET /api/v1/auth/session valida token, estado y rol
antes de mostrar el portal. Si falla la red se ofrece reintentar o usar otra
cuenta. Si el servidor rechaza la sesión, se vuelve al login. Al cerrar sesión,
se limpian las preferencias y los ViewModel del portal anterior y se solicita
revocar el token. Los endpoints siguen comprobando el rol en cada operación.

La cámara se solicita al utilizar las funciones de captura/escáner; declararla
en la app no inicia una solicitud global al abrir el login.

Para validar una instalación, inicia sesión como propietario, cierra sesión y
entra como guardia en el mismo APK. Repite tras cerrar y abrir Android. Comprueba
que cada cuenta sólo ve su portal y que la caseta anterior no se hereda al
cambiar de cuenta. Las pruebas JVM cubren selección por rol, contraseña temporal,
estado de moto y rechazo de roles/respuestas inválidos. La prueba HTTP aislada
cubre login común, restauración, permisos, recuperación y revocación.

Sube también el ZIP web actualizado: incluye auth/session y el login común.
La base existente ya guarda los roles; este cambio no requiere otra migración.
La activación real sigue requiriendo la conexión MySQL del hosting y la prueba
en un dispositivo. El APK es de depuración.
