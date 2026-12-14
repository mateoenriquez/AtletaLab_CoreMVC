# AtletaLab

Aplicación MVC de planificación de entrenamiento. Calcula cumplimiento, fatiga y tonelaje, propone ajustes semanales y recomienda plantillas según el historial compatible. El entrenador programa límites de carga y resuelve los casos que requieren intervención.

| Rol | Área | Funciones |
| --- | --- | --- |
| ADMIN | `/` | Usuarios, catálogos, asignación de responsables y auditoría |
| TRAINER | `/trainer` | Planes, evaluación, correcciones y ajustes de atletas asignados |
| ATHLETE | `/athlete` | Registro por serie, rutinas e historial propios |

## Requisitos

- PHP ≥8.2 con `intl`, `mbstring`, `pdo_mysql` y `simplexml`. Las pruebas también requieren `pdo_sqlite` y DOM. SMTP sobre TLS requiere OpenSSL. La carga de fotos de perfil requiere GD con soporte PNG y habilita JPG y WebP según el soporte de la instalación.
- MySQL ≥8.0.16 o MariaDB ≥10.6. Composer 2 instala CakePHP y Authentication. Node.js ≥20.19 y npm recompilan los estilos Sass.
- El usuario que ejecuta PHP necesita permisos de escritura en `tmp/` y `logs/`.

## Instalación local

1. Ejecuta `composer install` y `npm ci`. Usa `php bin/setup.php` si aún falta `config/app_local.php`. El comando genera el salt y conserva un archivo local existente.
2. Crea una base vacía `BASE_LOCAL` con `utf8mb4` y configura la conexión. Desde la raíz, entra al cliente con `mysql -h 127.0.0.1 -P 3306 -u USUARIO -p BASE_LOCAL` y ejecuta `SOURCE config/schema/atletalab.sql;`. Para incorporar el catálogo ampliado, ejecuta `php bin/cake.php core_upgrade BASE_LOCAL`.
3. Define temporalmente `ADMIN_PASSWORD` e inicializa `admin@atletalab.test` con el comando de abajo. Las demás cuentas sintéticas se habilitan con contraseñas de desarrollo desde **Configuración → Usuarios**.
4. Ejecuta `npm run build:css` y `composer serve`. Abre [AtletaLab local](http://127.0.0.1:8765).
5. Ejecuta `composer check` para validar sintaxis y flujos automatizados en SQLite en memoria.

Ejemplo para inicializar ADMIN en Bash. El valor se lee sin mostrarlo en la terminal.

```bash
read -rs -p 'Contraseña inicial de ADMIN: ' ADMIN_PASSWORD
printf '\n'
export ADMIN_PASSWORD
php bin/cake.php admin_password admin@atletalab.test
unset ADMIN_PASSWORD
```

## Configuración

PHP lee las variables del entorno y superpone los valores de `config/app_local.php` si el archivo existe. Guarda allí configuración privada cuando la web y las tareas programadas necesiten compartirla. El arranque prescinde de archivos `.env`.

| Variable | Uso |
| --- | --- |
| `SECURITY_SALT` | Valor aleatorio privado de al menos 32 caracteres. `php bin/setup.php` genera 64 caracteres hexadecimales para el archivo local. |
| `DB_HOST`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD`, `DB_DATABASE` | Conexión de la aplicación y CLI. El nombre de base se confirma en los comandos del Core. |
| `DATABASE_URL` | Alternativa de conexión mediante DSN de CakePHP. |
| `APP_FULL_BASE_URL` | URL base completa. Usa `http://127.0.0.1:8765` para el servidor local. |
| `APP_HTTPS`, `DEBUG` | En HTTP local, `APP_HTTPS=false`. En despliegue, `APP_HTTPS=true` y `DEBUG=false`. |
| `MAIL_MODE`, `MAIL_FROM`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` | Selección y credenciales de transporte. Los valores SMTP se detallan más abajo. |
| `ADMIN_PASSWORD` | Contraseña temporal para `admin_password`. Retírala del entorno al terminar. |

## Migración y despliegue

1. Configura las variables privadas y selecciona PHP 8.4 u 8.5 para la web y las tareas. Instala las dependencias con `composer install --no-dev --optimize-autoloader` y valida las extensiones con `composer check-platform-reqs --no-dev` y `php --ri gd`. Habilita la subida de archivos en la web con `upload_max_filesize` de al menos `3M` y `post_max_size` de al menos `8M` para que la aplicación pueda validar y comunicar su límite de 2 MiB. [Configuración de PHP en Alwaysdata](https://help.alwaysdata.com/en/docs/web-hosting/languages/php/configuration/)
2. Para una instalación nueva, importa `config/schema/atletalab.sql` en una base vacía y sigue el paso de inicialización de ADMIN. Si actualizas una instalación, respalda la base, verifica que se restaure por separado y ensaya `php bin/cake.php core_upgrade BASE_DE_PRUEBA` sobre esa copia. Comprueba que usuarios, rutinas y registros anteriores se conserven. Repite el comando y verifica que los datos e índices permanezcan estables.
3. Aplica `php bin/cake.php core_upgrade NOMBRE_DE_LA_BASE` con una cuenta que pueda modificar el esquema. En una actualización, pausa las escrituras y la tarea periódica antes de ejecutarlo. El DDL de MySQL realiza confirmaciones implícitas. Ante un error, conserva el mensaje, revisa la fase y reejecuta tras resolver la causa. Si debes revertir, restaura el respaldo en una base separada, valida y vuelve a apuntar la versión anterior a esa base.
4. Despliega `webroot/css/atletalab.css`, generado desde `assets/scss/atletalab.scss`. Crea un sitio de tipo PHP con **`webroot/`** como raíz pública, reescritura de rutas hacia `index.php` y redirección a HTTPS. [Configuración de sitios de Alwaysdata](https://help.alwaysdata.com/en/docs/web-hosting/sites/add-a-site/)
5. Verifica HTTPS y prueba el acceso, el cierre de sesión y la carga y eliminación de una foto por rol. Activa y verifica SMTP si se habilita recuperación. Ejecuta una vez `core_tick` y luego activa su tarea periódica.

### Tarea periódica

Programa `php bin/cake.php core_tick NOMBRE_DE_LA_BASE` cada cinco minutos desde la raíz del proyecto, con la misma configuración y versión de PHP que usa la aplicación. El comando procesa la última semana cerrada y devuelve totales de evaluaciones, aumentos, retornos y errores. Las claves únicas, el bloqueo por atleta y la verificación del estado vigente protegen los reintentos. Ante errores devuelve un estado distinto de cero y registra el contexto de la rutina en `logs/error.log`.

Ejemplo para cron en un servidor Linux. Ajusta las rutas a la instalación y al ejecutable de PHP.

```cron
*/5 * * * * cd /ruta/atletalab && /usr/bin/php bin/cake.php core_tick NOMBRE_DE_LA_BASE >> logs/core_tick.log 2>&1
```

En Alwaysdata crea una tarea **Comando** en **Avanzado → Tareas programadas** con un intervalo de cinco minutos. Usa `cd /ruta/atletalab && php bin/cake.php core_tick NOMBRE_DE_LA_BASE` para que `php` tome la versión elegida en **Entorno → PHP**. Verifica el estado de salida y el log de la primera ejecución en el panel. [Tareas programadas de Alwaysdata](https://help.alwaysdata.com/en/docs/web-hosting/tasks/)

`--include-demo` incorpora rutinas sintéticas persistidas en entornos de prueba. Para una semana anterior a la última cerrada, el entrenador puede generar la evaluación desde la ficha de la rutina.

## Operación del entrenador

- **Bandeja** muestra retornos vencidos, alertas, propuestas y correcciones pendientes. El entrenador publica los planes, fija los límites de aumento y registra su decisión sobre las excepciones.
- **Evaluaciones** relaciona el cumplimiento del plan con el volumen y la fatiga de esta rutina y de las otras rutinas. El vencimiento de una descarga permite restaurar los pesos previos incluso si el atleta descansó toda la semana. Al aprobar la descarga se puede autorizar ese retorno y revocarlo desde el plan.
- Al publicar o editar una rutina, escribir un nombre en **Compartir estructura como plantilla** permite a otros entrenadores reutilizarla para el mismo arquetipo y objetivo. Los pesos se fijan para cada atleta. Cambiar ejercicios, días, series o metas crea otra versión de la estructura o reutiliza una versión coincidente de la misma familia.

## Primer uso y guías

La primera visita al inicio de cada rol abre una bienvenida. Desde **Guía**, en la barra superior, puedes repetir la bienvenida, recorrer el menú o abrir la guía de la pantalla actual. El panel se coloca preferentemente abajo a la izquierda y cambia de posición para despejar el elemento señalado. El recorrido abre **Configuración** al explicar Usuarios, Arquetipos u Objetivos. En la guía de pantalla puedes usar los controles resaltados mientras está abierta. En todas las guías puedes retroceder, avanzar, omitir o finalizar. Cerrar conserva el paso para retomarlo desde **Guía**. El navegador guarda ese estado por cuenta y rol.

## Datos de demostración

Cualquier cuenta TRAINER puede abrir **Demostración** desde el menú. Los ocho casos usan el motor con datos ficticios de la sesión, permiten probar y reiniciar decisiones y prescinden de las asignaciones de atletas. La semilla CLI conserva su utilidad para probar los paneles con sesiones persistidas.

En una base de desarrollo, ejecuta `php bin/cake.php core_demo BASE_LOCAL` para cargar casos sintéticos de recomendación, empate, abandono por fatiga e historial insuficiente. Elena tiene planes de torso y tren inferior con series históricas para consultar la analítica. En una base de demostración anterior, el comando agrega planes de ejemplo y conserva las sesiones publicadas. Las cuentas nuevas, incluidas `demo.entrenador@atletalab.test` y `demo.atleta5@atletalab.test`, tienen el acceso deshabilitado hasta que ADMIN les defina una contraseña en Usuarios.

Para incorporar también a los cuatro atletas `.test` del SQL inicial, ejecuta `php bin/cake.php core_demo BASE_LOCAL --starter-athletes` en una base de desarrollo. Incluye **Push Pull Legs · Mateo**, Fullbody, Arnold Split adaptado, Funcional y Torso/Pierna. Cada día de trabajo tiene cinco o seis movimientos y las rutinas muestran sus días de descanso. En **Evaluaciones → Detalles**, el entrenador puede revisar las tres semanas sintéticas y desplegar las series por fecha.

El reparto de ejemplo combina carga, series, esfuerzo y recuperación. Los intervalos pueden superar las 48 horas entre estímulos del mismo patrón según la distribución semanal. [Guía de frecuencia de la NSCA](https://dxpprod.nsca.com/education/articles/kinetic-select/determination-of-resistance-training-frequency/) · [Posicionamiento ACSM sobre entrenamiento de resistencia](https://doi.org/10.1249/MSS.0000000000003897)

## Biblioteca de ejercicios

El catálogo base ampliado tiene 32 movimientos. TRAINER consulta el historial de un atleta asignado y ATHLETE ve sus propios registros. Los gráficos excluyen calentamientos y sesiones anuladas. Las fotos se sirven desde `webroot/img/exercises/`. [Free Exercise DB, revisión de las imágenes](https://github.com/yuhonas/free-exercise-db/tree/f00c92c7dcf1216a928a52c3706c7ce8e2f71ed5) · [Licencia](https://github.com/yuhonas/free-exercise-db/blob/f00c92c7dcf1216a928a52c3706c7ce8e2f71ed5/LICENSE.md)

## Verificación de cuenta y recuperación

En **Mi cuenta**, los tres roles pueden subir una foto desde **Foto de perfil**. El formulario indica los formatos habilitados en el servidor. Se aceptan archivos de hasta 2 MiB con cada lado entre 96 y 2048 px. La foto se recorta al centro y se guarda como PNG de 256 × 256 dentro de la base, así que el respaldo de la base también incluye las fotos. **Quitar foto** restaura la inicial del nombre.

Para probar en local, configura `APP_FULL_BASE_URL=http://127.0.0.1:8765` (ajusta el puerto). La bandeja local se activa automáticamente en una URL de loopback. Solicita el código en la web y consúltalo en la terminal desde la raíz del proyecto:

```text
php bin/cake.php account_inbox demo.atleta5@atletalab.test change
php bin/cake.php account_inbox demo.atleta5@atletalab.test reset
```

Usa `change` para cambiar la contraseña desde **Mi cuenta** y `reset` cuando uses **Olvidé mi contraseña**. El código tiene seis cifras, vence en diez minutos y se usa una sola vez. El nombre de usuario tiene su propio botón de guardado.

### Activar el remitente en Alwaysdata

1. Usa una dirección de correo de tu cuenta Alwaysdata como remitente.
2. Guarda estas variables en la configuración privada del sitio. Desde los servidores de Alwaysdata, este modo usa su servidor SMTP con TLS y prescinde de credenciales del buzón.

   ```text
   MAIL_MODE=alwaysdata
   MAIL_FROM=notificaciones@tu-dominio.example
   MAIL_HOST=smtp-TU_CUENTA.alwaysdata.net
   MAIL_PORT=465
   ```

3. Ejecuta la migración si la base proviene de una versión anterior. Prueba **Olvidé mi contraseña** con una cuenta de prueba cuyo buzón controles. Comprueba la recepción y, para validar el flujo completo, confirma el cambio y verifica el acceso a esa cuenta. El puerto 465 usa TLS implícito y el 587 usa STARTTLS. [Configuración oficial de Alwaysdata](https://help.alwaysdata.com/en/docs/emails/use-an-email-address/)

Para un transporte autenticado, usa `MAIL_MODE=smtp` y configura además `MAIL_USERNAME` y `MAIL_PASSWORD`. Ambos modos admiten el bloque `AtletaLab.mail` de `config/app_local.php` con las claves correspondientes `mode`, `from`, `host`, `port`, `username` y `password`.

## Entrega académica

El informe de Avance 3 incluye la matriz funcional, el changelog, las comprobaciones y el guion de sustentación. [Avance 3](docs/AVANCE_3.md) · [Arquitectura y flujos](ARCHITECTURE.md) · [Guía operativa](AGENTS.md)

Foto de acceso de Anastasia Shuraeva. [Foto en Pexels](https://www.pexels.com/photo/a-strong-woman-lifting-a-barbell-4944312/) · [Licencia](https://www.pexels.com/license/)

[Licencia MIT](LICENSE.txt) · [Sitio en Alwaysdata](https://mateo-enriquez.alwaysdata.net/)
