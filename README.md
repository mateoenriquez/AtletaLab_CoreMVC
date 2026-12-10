# AtletaLab

Aplicación MVC de planificación de entrenamiento. Calcula cumplimiento, fatiga y tonelaje, propone ajustes semanales y recomienda plantillas según el historial compatible. El entrenador programa límites de carga y resuelve los casos que requieren intervención.

| Rol | Área | Funciones |
| --- | --- | --- |
| ADMIN | `/` | Usuarios, catálogos, asignación de responsables y auditoría |
| TRAINER | `/trainer` | Planes, evaluación, correcciones y ajustes de atletas asignados |
| ATHLETE | `/athlete` | Registro por serie, rutinas e historial propios |

## Desarrollo local

1. Ejecutar `composer install` y `npm ci`. Usar `php bin/setup.php` para crear `config/app_local.php` y ajustar la conexión.
2. Para una base vacía, importar `config/schema/atletalab.sql` y ejecutar `php bin/cake.php core_upgrade BASE_LOCAL` para cargar el catálogo ampliado. Para una instalación anterior, respaldar primero la base y ejecutar el mismo comando con su nombre real.
3. Establecer la clave inicial desde un valor temporal en `ADMIN_PASSWORD` con `php bin/cake.php admin_password admin@atletalab.test`.
4. Ejecutar `npm run build:css` y `composer serve`. Abrir `http://127.0.0.1:8765` e ingresar con la cuenta correspondiente.
5. Ejecutar `composer check` para comprobar sintaxis y pruebas en SQLite aislada.

### Operación del entrenador

- **Bandeja** muestra retornos vencidos, alertas, propuestas y correcciones pendientes. El entrenador publica los planes, fija los límites de aumento y registra su decisión sobre las excepciones.
- **Evaluaciones** relaciona el cumplimiento del plan con el volumen y la fatiga de esta rutina y de las otras rutinas. El vencimiento de una descarga permite restaurar los pesos previos incluso si el atleta descansó toda la semana. Al aprobar la descarga se puede autorizar ese retorno y revocarlo desde el plan.
- Al publicar o editar una rutina, escribir un nombre en **Compartir estructura como plantilla** permite a otros entrenadores reutilizarla para el mismo arquetipo y objetivo. Los pesos se fijan para cada atleta. Cambiar ejercicios, días, series o metas crea otra versión de la estructura o reutiliza una versión coincidente de la misma familia.
- Para automatizar fuera de las peticiones web, programar `php bin/cake.php core_tick NOMBRE_DE_LA_BASE` cada cinco minutos desde la raíz del proyecto y con el mismo entorno de base de datos que la aplicación. El comando guarda la evaluación de la última semana cerrada y aplica los aumentos o retornos autorizados que siguen vigentes. El comando permite `--include-demo` para incluir las rutinas sintéticas persistidas en pruebas.
- En una instalación existente, aplicar antes `php bin/cake.php core_upgrade NOMBRE_DE_LA_BASE` con una cuenta autorizada para cambiar el esquema y con respaldo de la base.

## Datos de demostración

Cualquier cuenta TRAINER puede abrir **Demostración** desde la bandeja o el menú. Los ocho casos usan el motor con datos ficticios de la sesión, permiten probar y reiniciar decisiones y prescinden de las asignaciones de atletas. La semilla CLI conserva su utilidad para probar los paneles con sesiones persistidas.

En una base de desarrollo, ejecutar `php bin/cake.php core_demo BASE_LOCAL` para cargar casos sintéticos de recomendación, empate, abandono por fatiga e historial insuficiente. Elena tiene planes de torso y tren inferior con series históricas para consultar la analítica. En una base de demostración anterior, el comando agrega los planes de ejemplo y conserva las sesiones publicadas. Las cuentas `demo.entrenador@atletalab.test` y `demo.atleta5@atletalab.test` tienen claves iniciales aleatorias. ADMIN puede definirles claves de desarrollo en Usuarios.

Para incorporar también a los cuatro atletas `.test` del SQL inicial, ejecuta `php bin/cake.php core_demo BASE_LOCAL --starter-athletes` en una base de desarrollo. Incluye **Push Pull Legs · Mateo**, Fullbody, Arnold Split adaptado, Funcional y Torso/Pierna. Cada día de trabajo tiene cinco o seis movimientos y las rutinas muestran sus días de descanso. En **Evaluaciones → Detalles**, el entrenador puede revisar las tres semanas sintéticas y desplegar las series por fecha.

El reparto de ejemplo combina carga, series, esfuerzo y recuperación. Los intervalos pueden superar las 48 horas entre estímulos del mismo patrón según la distribución semanal. [Guía de frecuencia de la NSCA](https://dxpprod.nsca.com/education/articles/kinetic-select/determination-of-resistance-training-frequency/) · [Posicionamiento ACSM sobre entrenamiento de resistencia](https://doi.org/10.1249/MSS.0000000000003897)

## Biblioteca de ejercicios

El catálogo base ampliado tiene 32 movimientos. TRAINER consulta el historial de un atleta asignado y ATHLETE ve sus propios registros. Los gráficos excluyen calentamientos y sesiones anuladas. Las fotos se sirven desde `webroot/img/exercises/`. [Free Exercise DB, revisión de las imágenes](https://github.com/yuhonas/free-exercise-db/tree/f00c92c7dcf1216a928a52c3706c7ce8e2f71ed5) · [Licencia](https://github.com/yuhonas/free-exercise-db/blob/f00c92c7dcf1216a928a52c3706c7ce8e2f71ed5/LICENSE.md)

## Verificación de cuenta y recuperación

Para probar en local, configura `APP_FULL_BASE_URL=http://127.0.0.1:8765` (ajusta el puerto). La bandeja local se activa automáticamente en una URL de loopback. Solicita el código en la web y consúltalo en la terminal desde la raíz del proyecto:

```text
php bin/cake.php account_inbox demo.atleta5@atletalab.test change
php bin/cake.php account_inbox demo.atleta5@atletalab.test reset
```

Usa `change` para cambiar la contraseña desde **Mi cuenta** y `reset` cuando uses **Olvidé mi contraseña**. El código tiene seis cifras, vence en diez minutos y se usa una sola vez. El nombre de usuario tiene su propio botón de guardado.

### Activar el remitente en Alwaysdata

1. Crea una cuenta de correo en el panel de Alwaysdata y anota la dirección completa. Usa una cuenta que pertenezca al dominio del sitio.
2. Guarda estas variables como configuración privada del sitio. También puedes usar el bloque `AtletaLab.mail` de `config/app_local.php` con las claves `mode`, `from`, `host`, `port`, `username` y `password`.

   ```text
   MAIL_MODE=smtp
   MAIL_FROM=notificaciones@tu-dominio.example
   MAIL_HOST=smtp-TU_CUENTA.alwaysdata.net
   MAIL_PORT=465
   MAIL_USERNAME=notificaciones@tu-dominio.example
   MAIL_PASSWORD=<contraseña del buzón>
   ```

3. Aplica `php bin/cake.php core_upgrade NOMBRE_DE_LA_BASE` con la copia de la base ya creada. Prueba **Olvidé mi contraseña** con una cuenta cuyo buzón controles. Alwaysdata también documenta el puerto 587 para STARTTLS. [Configuración oficial de Alwaysdata](https://help.alwaysdata.com/en/docs/emails/use-an-email-address/)

Foto de acceso de Anastasia Shuraeva. [Foto en Pexels](https://www.pexels.com/photo/a-strong-woman-lifting-a-barbell-4944312/) · [Licencia](https://www.pexels.com/license/)

[Arquitectura y flujos](ARCHITECTURE.md) · [Guía operativa](AGENTS.md) · [Licencia MIT](LICENSE.txt) · [Sitio en Alwaysdata](https://mateo-enriquez.alwaysdata.net/)
