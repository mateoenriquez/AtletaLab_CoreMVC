# AtletaLab

AtletaLab reúne la planificación del entrenamiento de fuerza, el registro por serie y la evaluación semanal en un solo lugar. El entrenador puede decidir cuándo ajustar las cargas con base en el cumplimiento y la fatiga registrada, y el atleta conserva el historial de lo que entrenó.

## Vista previa o demo

[Abre AtletaLab en Alwaysdata](https://mateo-enriquez.alwaysdata.net/). El despliegue abre en la pantalla de inicio de sesión. Para explorar con datos ficticios, usa la [demostración local](#datos-de-demostración).

![Resumen de administración de AtletaLab con datos ficticios y el paso Usuarios de la guía resaltado en el menú Configuración](docs/media/recorrido-administracion.png)

## Stack tecnológico

| Tecnología | Función |
| --- | --- |
| PHP ≥8.2, CakePHP 5.2 y CakePHP Authentication 3 | Rutas, controladores MVC, validación, sesiones e inicio de sesión. Composer instala las dependencias. |
| MySQL o MariaDB | Almacenan cuentas, planes, sesiones, evaluaciones y auditoría. Las transacciones coordinan los cambios de carga. |
| Vistas PHP, JavaScript nativo y Dart Sass | Renderizan los paneles y gestionan la captura de series, la analítica y las guías interactivas. |
| PHPUnit y SQLite | Ejecutan pruebas de HTTP, modelos y reglas de entrenamiento en una base aislada. |
| Alwaysdata | Aloja la aplicación PHP y MariaDB, el transporte SMTP y la tarea periódica. |

## Decisiones técnicas y arquitectura

**Un ajuste de carga debe preservar lo que el atleta tenía prescrito cuando entrenó.** Cada cambio del plan genera una versión. Al confirmar una sesión se conserva una copia de la prescripción que se usó, y las correcciones quedan como revisiones. Así se puede volver a evaluar una semana con sus pesos y metas vigentes en ese momento.

Las vistas y los controladores de CakePHP comparten los servicios del motor con la consola. La evaluación compara las series de trabajo con la carga prescrita, calcula cumplimiento y fatiga, y decide si el resultado admite el ajuste autorizado por el entrenador. `core_tick` vuelve a comprobar la autorización y el estado del plan antes de escribir. Las claves únicas y los bloqueos por atleta permiten repetir la tarea sin duplicar evaluaciones ni ajustes.

La base guarda fechas en UTC. El motor cierra las semanas según la zona horaria de Guayaquil. El acceso combina el rol con la pertenencia de la rutina o la asignación del entrenador. [Arquitectura y reglas de cálculo](ARCHITECTURE.md)

## Instalación y ejecución

### Requisitos

- PHP ≥8.2 con `intl`, `mbstring`, `PDO`, `pdo_mysql` y `SimpleXML`. Las fotos requieren GD con soporte PNG. JPEG y WebP dependen de GD. SMTP con TLS requiere OpenSSL y las pruebas requieren `pdo_sqlite` y DOM.
- Composer 2, Node.js ≥20.19 con npm y un servidor MySQL ≥8.0.16 o MariaDB ≥10.6 con su cliente de consola.
- Permisos de escritura para PHP en `tmp/` y `logs/`.

### Puesta en marcha local

**1. Descarga el proyecto e instala sus dependencias.** Ejecuta los pasos desde la raíz del repositorio.

```sh
git clone https://github.com/mateoenriquez/AtletaLab_CoreMVC.git
cd AtletaLab_CoreMVC
composer install
npm ci
```

**2. Configura la aplicación.** Si falta `config/app_local.php`, ejecuta `php bin/setup.php` para generarlo con un salt aleatorio. Define la conexión y la URL en el entorno del proceso o en ese archivo privado, que Git ignora. Los valores escritos en el archivo prevalecen sobre la configuración base.

| Variables | Uso |
| --- | --- |
| `SECURITY_SALT` | Valor privado y aleatorio de al menos 32 caracteres. El script de instalación genera uno de 64. |
| `DB_HOST`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD`, `DB_DATABASE` | Conexión a la base. En los ejemplos, la base se llama `atletalab_local` y el servidor escucha en `127.0.0.1:3306`. |
| `DATABASE_URL` | Alternativa para definir la conexión mediante un DSN de CakePHP. |
| `APP_FULL_BASE_URL`, `APP_HTTPS`, `DEBUG` | Para el servidor local, usa `http://127.0.0.1:8765`, `false` y `true`, respectivamente. |
| `ADMIN_PASSWORD` | Contraseña temporal para inicializar ADMIN. Quítala del entorno después de ejecutar el comando. |
| `MAIL_MODE`, `MAIL_FROM`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` | Transporte de verificación de registro y recuperación. El modo `auto` habilita la bandeja local en una URL de loopback. |
| `REGISTRATION_DEMO` | Usa `true` para registrar atletas ficticios `@atletalab.test` en una base local aislada con bandeja de pruebas. |

**3. Prepara la base de datos.** Crea una base vacía `atletalab_local` con `utf8mb4` y configura su usuario y contraseña en el paso anterior. Desde la raíz, abre el cliente con `mysql -h 127.0.0.1 -P 3306 -u TU_USUARIO -p atletalab_local` (o `mariadb`) y ejecuta:

```sql
SOURCE config/schema/atletalab.sql;
```

Sal del cliente y ejecuta `php bin/cake.php core_upgrade atletalab_local` para completar el esquema y cargar el catálogo ampliado. Si ya tienes una base con datos, sigue el [procedimiento de migración](#migración-y-despliegue).

**4. Inicializa la cuenta ADMIN.** En Bash, captura una contraseña de al menos 12 caracteres sin mostrarla en la terminal.

```bash
read -rs -p 'Contraseña inicial de ADMIN: ' ADMIN_PASSWORD
printf '\n'
export ADMIN_PASSWORD
php bin/cake.php admin_password admin@atletalab.test
unset ADMIN_PASSWORD
```

En PowerShell 7 puedes usar `$env:ADMIN_PASSWORD = Read-Host 'Contraseña inicial de ADMIN' -MaskInput`, ejecutar el mismo comando PHP y quitar la variable con `Remove-Item Env:ADMIN_PASSWORD`.

**5. Compila los estilos y arranca el servidor.**

```sh
npm run build:css
composer serve
```

Abre [AtletaLab local](http://127.0.0.1:8765/) e inicia sesión con `admin@atletalab.test` y la contraseña que acabas de definir. `composer check` verifica la sintaxis y ejecuta las pruebas automatizadas en SQLite.

### Migración y despliegue

1. Configura la URL pública, `APP_HTTPS=true` y `DEBUG=false`. Usa la misma versión de PHP en web y consola. Instala con `composer install --no-dev --optimize-autoloader`. Verifica con `composer check-platform-reqs --no-dev` y `php --ri gd`. Para admitir la validación de fotos de hasta 2 MiB, configura `upload_max_filesize` en al menos `3M` y `post_max_size` en al menos `8M`. [Configuración de PHP en Alwaysdata](https://help.alwaysdata.com/en/docs/web-hosting/languages/php/configuration/)
2. En una instalación nueva, importa el SQL inicial e inicializa ADMIN. En una actualización, respalda la base, verifica que puedas restaurarla por separado y ensaya `php bin/cake.php core_upgrade BASE_DE_PRUEBA` dos veces sobre esa copia. Comprueba que usuarios, rutinas e historial se conserven.
3. Pausa las escrituras y la tarea periódica durante la actualización. Ejecuta `php bin/cake.php core_upgrade NOMBRE_DE_LA_BASE` con una cuenta que pueda cambiar el esquema. El DDL puede confirmar cambios de forma implícita. Si necesitas revertir, restaura el respaldo en una base separada, verifícala y vuelve a apuntar la versión anterior a esa base.
4. Publica `webroot/` como raíz del sitio con reescritura hacia `index.php` y redirección a HTTPS. Incluye `webroot/css/atletalab.css`, generado por `npm run build:css`. [Configuración de sitios en Alwaysdata](https://help.alwaysdata.com/en/docs/web-hosting/sites/add-a-site/)
5. Comprueba el acceso y las fotos por rol, prueba la recuperación en un buzón de prueba que controles y valida la primera ejecución de la [tarea periódica](#tarea-periódica).

Para el SMTP interno de Alwaysdata, usa `MAIL_MODE=alwaysdata`, una dirección remitente de tu cuenta en `MAIL_FROM`, `MAIL_HOST=smtp-TU_CUENTA.alwaysdata.net` y `MAIL_PORT=465` para TLS implícito o `587` para STARTTLS. Para SMTP autenticado, usa `MAIL_MODE=smtp` y añade `MAIL_USERNAME` y `MAIL_PASSWORD`. Ambos modos admiten los valores equivalentes en `AtletaLab.mail` dentro de la configuración privada. [Configuración de correo de Alwaysdata](https://help.alwaysdata.com/en/docs/emails/use-an-email-address/)

## Ejemplos de uso

| Rol | Entrada | Flujo típico |
| --- | --- | --- |
| ADMIN | `/` | Crea cuentas en **Configuración → Usuarios**, asigna un entrenador desde **Seguimiento** y consulta la actividad en **Resumen**. |
| TRAINER | `/trainer` | Publica un plan para un atleta asignado, fija los límites de aumento y revisa **Evaluaciones** y **Correcciones**. Puede compartir la estructura como plantilla y ajustar los pesos para cada atleta. |
| ATHLETE | `/athlete` | Abre una rutina, registra el peso, las repeticiones y el esfuerzo percibido (RPE), confirma la sesión y consulta su **Historial**. |

Desde **Guía**, cada rol puede abrir la bienvenida, el recorrido del panel o la guía de pantalla, y avanzar, omitir o retomar. En **Mi cuenta** (`/mi-cuenta`) puedes cambiar tu nombre de usuario, contraseña o foto. **Quitar foto** devuelve la inicial. El formulario admite hasta 2 MiB y entre 96 y 2048 px por lado. La base guarda la foto recortada como PNG de 256 × 256 px.

### Registro y evaluación inicial

1. Desde **Iniciar sesión**, elige **Registrarme como atleta**. Indica tus datos, experiencia reciente y objetivo, y confirma el código de correo de seis cifras. La cuenta se crea al verificarlo.
2. Desde **Seguimiento**, ADMIN consulta la evaluación inicial y asigna el entrenador responsable. El responsable revisa el arquetipo desde la ficha del atleta y abre el editor de la primera rutina.
3. El editor sugiere una estructura para el arquetipo y el objetivo. El entrenador revisa ejercicios, calendario y cargas, y publica la rutina. Tras registrar las sesiones, el entrenador revisa la evaluación y cierra la ejecución. El resultado comparable se suma al historial de la versión compartida.

Para probar el correo de registro con la bandeja local, usa `php bin/cake.php account_inbox nueva.atleta@atletalab.test register` con el correo que introdujiste en el formulario.

### Datos de demostración

El rol TRAINER puede abrir **Demostración** para recorrer ocho casos ficticios guardados en la sesión. Para explorar los tres paneles con datos persistidos, carga los ejemplos en una base local de prueba y habilita las cuentas `.test` desde **Configuración → Usuarios**. Entre ellas están `demo.entrenador@atletalab.test` y `demo.atleta5@atletalab.test`.

```sh
php bin/cake.php core_demo atletalab_local
```

La opción `--starter-athletes` añade ejemplos para los cuatro atletas de la instalación inicial en una base de pruebas. La semilla habitual añade atletas ficticios con planes publicados, registros por serie y evaluaciones. En **Evaluaciones → Detalles**, el entrenador puede consultar las semanas de ejemplo y las series por fecha.

En una base local aislada, `php bin/cake.php core_demo atletalab_local --feedback` añade tres ejecuciones de **Cuerpo completo · Hipertrofia intermedia**. Dos ya están cerradas y la de **Marta Ejemplo** queda lista para revisar y cerrar. Registra otro atleta de prueba del mismo perfil, asígnalo a Sara y revisa su evaluación inicial. Compara las plantillas de referencia antes y después de cerrar la rutina de Marta como completada. Al contar tres atletas elegibles, la plantilla muestra IEH 98,00. El resultado se agrega al historial de demostración.

### Recuperación en local

Solicita un código desde **Olvidé mi contraseña** (`/recuperar-acceso`) para una cuenta de prueba habilitada. Con la bandeja local activa, léelo desde la raíz del proyecto.

```sh
php bin/cake.php account_inbox demo.atleta5@atletalab.test reset
```

Usa `change` si solicitaste el código desde **Mi cuenta**. El código tiene seis cifras, vence en diez minutos y se puede usar una vez.

### Tarea periódica

En Alwaysdata, programa una tarea **Comando** cada cinco minutos desde **Avanzado → Tareas programadas**. Ejecuta desde la raíz del proyecto y usa el nombre exacto de la base configurada.

```sh
cd /ruta/atletalab && php bin/cake.php core_tick NOMBRE_DE_LA_BASE
```

La tarea evalúa la última semana cerrada y aplica los aumentos o retornos autorizados que estén vigentes. Revisa el estado de salida y los totales de la primera ejecución. Una salida en cero es normal si faltan rutinas aptas o ajustes pendientes. El detalle de los errores se registra en `logs/error.log`. Reserva `--include-demo` para una base aislada de prueba, ya que incorpora las rutinas ficticias al conjunto habitual. [Tareas programadas en Alwaysdata](https://help.alwaysdata.com/en/docs/web-hosting/tasks/)

## Estructura del proyecto

```text
.
├── assets/scss/        Estilos fuente de la interfaz
├── bin/                Acceso a la consola y scripts de instalación
├── config/
│   ├── guides/         Guías por rol y pantalla
│   └── schema/         Esquema SQL de instalación
├── src/
│   ├── Command/        Migración, datos de demostración y tarea periódica
│   ├── Controller/     Puntos de entrada HTTP
│   ├── Model/          Entidades y tablas de CakePHP
│   └── Service/        Planes, sesiones, evaluación y cuentas
├── templates/          Vistas PHP
├── tests/              Pruebas y esquema SQLite
├── webroot/            Raíz pública, CSS compilado, JavaScript e imágenes
└── docs/               Evidencia académica y vista previa
```

## Estado, mejoras y limitaciones

La entrega está cerrada y la aplicación está desplegada en Alwaysdata. Las pruebas de registro y auditoría del Core se ejecutaron en una copia privada con SQLite y datos ficticios. La base de producción se mantuvo intacta durante esas pruebas.

### Checklist final

| Comprobación | ¿Verificada? | Resultado |
| --- | --- | --- |
| Despliegue, respaldo y migración | Sí | Se respaldó la base antes de migrarla. La versión con registro de atletas y rutinas de demostración está publicada en Alwaysdata. |
| Acceso de ADMIN, TRAINER y ATHLETE | Sí | Se comprobó el acceso a los tres paneles en una copia de prueba. |
| Registro de atletas por correo | Sí | Llegó un código nuevo al buzón de prueba. Al validarlo, se creó el perfil ficticio **Intermedio · Hipertrofia** y el atleta pudo iniciar sesión. |
| Recuperación de acceso por correo | Sí | Se comprobó la recepción del código de recuperación en un buzón de prueba. |
| Auditoría y retroalimentación del Core | Sí | El entrenador cerró la rutina de Marta Ejemplo con el objetivo completado. La plantilla pasó de 2 a 3 atletas con PER comparable y el Core la recomendó con un IEH de 98,00. |
| Separación de la evidencia de demostración | Sí | Se comprobó que las recomendaciones para el origen real excluyen la plantilla ficticia. |
| Tarea programada `core_tick` | Sí | En una prueba aislada de MariaDB, generó una evaluación y aplicó un aumento autorizado. La segunda ejecución dejó los contadores en cero. |
| Código publicado y pruebas automatizadas | Sí | Se publicó la versión de la aplicación en `main` y pasaron las 223 pruebas. [Commit de la aplicación](https://github.com/mateoenriquez/AtletaLab_CoreMVC/commit/8c1467ed2eb1c1439a429da894202be994143c28) |
| Limpieza de la copia de prueba | Sí | Se eliminaron la copia privada y su base SQLite. El panel de Alwaysdata confirmó la revocación de la clave SSH temporal. |

### Alcance y mejoras

- **Alcance actual.** Las evaluaciones automáticas cubren la última semana cerrada. El entrenador puede seleccionar semanas anteriores en la ficha de la rutina. Los registros heredados sin detalle por serie se conservan como resúmenes históricos.
- **Posibles mejoras.** Ampliar el análisis con repeticiones en reserva (RIR), estimación de una repetición máxima (e1RM) y duración de la sesión. El modelo actual usa las series, las cargas y el RPE.

[Informe original del Avance 3](docs/AVANCE_3.md)

## Contribución, autoría y licencia

**Autoría.** Mateo Enriquez, proyecto de Ingeniería Web de la UDLA.

**Contribución.** Abre un issue con los pasos para reproducir el caso o envía un pull request con el cambio y el resultado de `composer check`. Usa datos ficticios en capturas y ejemplos. [Guía operativa del repositorio](AGENTS.md)

**Licencia.** El código se comparte bajo la [licencia MIT](LICENSE.txt). La fotografía de inicio de sesión es de Anastasia Shuraeva y las imágenes del catálogo proceden de Free Exercise DB. [Foto en Pexels](https://www.pexels.com/photo/a-strong-woman-lifting-a-barbell-4944312/) · [Licencia de Pexels](https://www.pexels.com/license/) · [Licencia de Free Exercise DB](https://github.com/yuhonas/free-exercise-db/blob/f00c92c7dcf1216a928a52c3706c7ce8e2f71ed5/LICENSE.md)
