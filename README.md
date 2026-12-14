# DevShark · Portal y Android conectados

PHP 8.1+, JavaScript, CSS y MySQL/MariaDB en XAMPP o cPanel.
El portal conserva la organización MVC de FieldService.

La aplicación Android vinculada está en:
C:/Users/jchernandezm/AndroidStudioProjects/IS_project_parteAS-main/IS_project_parteAS-main

Una sola aplicación Android, DevShark, usa https://devshark.com.mx/ y la API PHP
/api/v1/. El backend PHP antiguo dentro de la carpeta Android queda como
referencia; el backend compartido activo está en este proyecto, ProyectoWebIS.

## Activar el dominio

1. Conserva la base de cPanel y cambia la contraseña de su usuario MySQL.
2. Sube outputs/DevShark_Web_cPanel.zip y extrae su contenido en la raíz
   del documento del dominio, normalmente public_html.
3. Abre https://devshark.com.mx/setup.php.
4. Usa la clave local de outputs/CLAVE_INSTALACION.txt y escribe los datos
   MySQL, el remitente y tu nuevo administrador.
5. Comprueba https://devshark.com.mx/api/v1/health e instala outputs/DevShark_1.3_Debug.apk.

Guía completa: docs/INSTALACION_CPANEL.md.

El instalador requiere HTTPS, clave y CSRF; se cierra tras crear el administrador.
El ZIP conserva fuera las contraseñas, la clave QR local y los datos de pruebas.
La clave QR del hosting se genera al instalar. El hash del código de instalación
sí se incluye; el código original permanece en tu equipo.

## Flujos conectados

- Solicitud abierta de propietario con datos, tipo de usuario, INE y credencial.
- Revisión administrativa obligatoria; el administrador aprueba, rechaza o corrige el correo.
- La aprobación incorpora al propietario al padrón del periodo vigente.
- Inicio de sesión único con correo o número de empleado; vistas según rol del servidor.
- Restauración de sesión validada, cierre, recuperación y revocación de tokens Android.
- Registro de moto con foto de moto, foto de placa y tarjeta de circulación.
- Aprobación, rechazo, suspensión y baja lógica desde el portal.
- QR fijo semestral con autorización vigente.
- Escaneo del guardia, selección de moto y fotos de entrada.
- Entrada/salida transaccional e idempotencia para reintentos.
- Historial, perfil, dentro ahora, dashboard, reportes CSV e incidencias.
- Periodos, padrón CSV, guardias, notificaciones del panel y auditoría.

El registro y la recuperación de acceso se atienden desde el portal, sin códigos por correo.
Para actualizar una instalación existente, seguir docs/ACTUALIZACION_1_3.md.
El proveedor push y las exportaciones XLSX/PDF no están implementados.

## Carpetas

    config/          Aplicación, rutas, módulos y conexión PDO
    controllers/     Controladores web por módulo
    models/          Consultas y paginación
    services/        Reglas compartidas de web y Android
    views/           Layout, auth, errors y superAdmin
    css/ y js/       Recursos locales separados por módulo
    includes/        Bootstrap, sesión, CSRF, helpers y menú
    api/v1/          API de propietario y guardia
    database/        Esquema, catálogos y migración móvil
    templates/       Plantilla CSV del padrón
    uploads/private/ Documentos y evidencias con acceso protegido
    tmp/             Sesiones, temporales y registros privados
    outputs/         Paquete web, clave de instalación y APK
    utils/           Instalación, claves y empaquetado
    docs/            Arquitectura, contratos y guía de cPanel
    tests/           Pruebas HTTP/MySQL con datos sintéticos

## XAMPP / desarrollo

Apache: abrir http://localhost/ProyectoWebIS/. La ruta se detecta automáticamente.
Para la vista previa vacía usar el enlace local del login.

Para una instalación local operativa puedes usar setup.php con una base vacía.
En local se permite MySQL sin contraseña si así está configurado XAMPP.
Para crear manualmente la base, importar database/schema.sql, luego
database/seeds/catalogos.sql y las migraciones 001_mobile_integration.sql y
002_manual_owner_approval.sql, en ese orden.
Configurar config/db.local.php a partir del ejemplo local. Para cPanel existe
config/db.cpanel.example.php. Las variables DEVSHARK_DB_* tienen precedencia
para poder probar contra una base aislada.

Sin Apache, en PowerShell:

    $uploadTemp = Join-Path (Get-Location) 'tmp/php-uploads'
    New-Item -ItemType Directory -Force $uploadTemp | Out-Null
    php -d display_errors=0 -d "upload_tmp_dir=$uploadTemp" -S 127.0.0.1:8085 utils/dev-router.php

El teléfono puede usar adb reverse o la IP LAN de la PC. Para un APK debug local:

    gradlew.bat :app:assembleDebug :app:testDebugUnitTest -Pcontrolmotos.baseUrl=http://10.0.2.2:8085/

La variante release fija HTTPS y el dominio DevShark; debug permite la URL de
desarrollo. Se usa JDK 21, Gradle 9.5 y SDK Android 37. El módulo físico App se
declara explícitamente para evitar diferencias de mayúsculas entre sistemas.

No hay sabores propietario/guardia ni selector de rol. El único paquete es
com.brian.is_project_v100. Ver docs/ANDROID_UNICO.md para el flujo de cada cuenta.

## Pruebas y entrega

tests/integration_mobile.py inicia dos procesos PHP y una base nueva
devshark_it_* local. Valida instalación, permisos, solicitudes sin padrón previo, aprobación administrativa, registro,
archivos, cupo, aprobaciones, QR, concurrencia, reintentos, recuperación y datos
del portal. Nunca utiliza la base de FieldService ni los datos de producción.

Para reconstruir el paquete web:

    php utils/generate_setup_key.php
    python utils/package_deployment.py

Usa el Python incluido en tu entorno o una instalación de Python 3.
La firma de distribución Android se configura aparte del APK debug entregado.
# IS_proyect_parteWEB
