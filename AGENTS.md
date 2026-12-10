# Guía operativa para agentes

## Contexto

AtletaLab gestiona rutinas, sesiones por serie y progresión de cargas. TRAINER fija límites y revisa excepciones. El proceso periódico evalúa semanas cerradas y aplica ajustes autorizados. ATHLETE registra y consulta su historial. ADMIN administra y audita.
PHP ≥8.1, CakePHP 5.2.16, Authentication 3.3.7, MySQL/MariaDB, vistas PHP, JavaScript nativo y Dart Sass 1.108.2.

**Consultar [ARCHITECTURE.md](ARCHITECTURE.md) antes de diseñar funcionalidades, cambiar entidades o permisos y refactorizar módulos críticos.** La sección 8 fija las reglas de PER, fatiga, progresión, historial, IEH y separación de datos sintéticos. Los diagramas previos sirven como referencia de diseño.

## Entorno y comandos

Requiere Composer, Node 20.19+ y npm para estilos, MySQL 8.0.16+ o MariaDB 10.6+, PHP con `intl`, `mbstring`, `pdo_mysql` y `simplexml`. PHPUnit usa `pdo_sqlite` y DOM. `tmp/` y `logs/` deben ser escribibles.

Configurar `SECURITY_SALT` aleatorio de al menos 32 caracteres y `DB_HOST`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD`, `DB_DATABASE` o `DATABASE_URL`. Ajustes `APP_HTTPS`, `APP_FULL_BASE_URL` y `DEBUG`. Usar entorno o `config/app_local.php` ignorado. `config/bootstrap.php` carece de lector `.env`. Usar `APP_HTTPS=false` en HTTP local.

| Acción | Comando |
| --- | --- |
| Instalar dependencias | `composer install` y `npm ci` |
| Configurar localmente | `php bin/setup.php` si falta `config/app_local.php` |
| Instalar en base vacía | Abrir `mysql -h 127.0.0.1 -P 3306 -u USUARIO -p BASE_LOCAL`, ejecutar `SOURCE config/schema/atletalab.sql;` |
| Actualizar datos existentes | `php bin/cake.php core_upgrade BASE_LOCAL`, con respaldo de la base |
| Cargar demostración | `php bin/cake.php core_demo BASE_LOCAL` |
| Evaluar y aplicar ajustes autorizados | `php bin/cake.php core_tick BASE_LOCAL`. Programar su ejecución periódica en el entorno de operación. |
| Leer código de prueba | `php bin/cake.php account_inbox CORREO change` o `php bin/cake.php account_inbox CORREO reset`. Ver README para configurar SMTP. |
| Inicializar ADMIN | Con `ADMIN_PASSWORD` temporal, `php bin/cake.php admin_password admin@atletalab.test` |
| Servir localmente | `composer serve`, puerto 8765 |
| Compilar o vigilar SCSS | `npm run build:css` o `npm run watch:css` |
| Sintaxis | `php bin/check.php` y `node --check webroot/js/training.js`. El repositorio carece de linter de estilo. |
| Pruebas | `composer test`. `composer check` incluye sintaxis PHP y pruebas HTTP, de modelos y del Core en SQLite aislada. |

## Convenciones

- PHP con `strict_types=1`, cuatro espacios, clases PascalCase y métodos/variables camelCase. SQL usa nombres de tabla snake_case y columnas camelCase. Rutas explícitas en `config/routes.php`.
- CRUD mediante `AdminController`, `config/admin.php` y `AppTable`. Validar en `validationDefault()` y `buildRules()`. Usar `TrainingInput` para payloads de entrenamiento y `h()` en vistas.
- Mantener 302 con Flash al guardar y 422 para errores de entrada. Selectores JSON mediante `AppController::json()`, con `data` o `error`. Aplicar CSRF, método de escritura explícito, rol vigente y alcance por ID.
- Guardar timestamps en UTC e interpretar semanas con `TrainingCalendar` en Guayaquil. Mantener snapshots y revisiones. Usar BEM en los componentes nuevos y compilar desde `assets/scss/atletalab.scss`.

## Zonas frágiles

- `AppController`, `TrainingStore::athlete()/routine()` y `SessionService` delimitan el acceso a cada atleta. Mantener los tres paneles separados también ante URL directa.
- `AccountController`, `AccountCodes` y `AccountMail` separan identidad, cambios verificados y entrega de códigos. Mantener la bandeja local fuera del directorio público. Roles carece de rutas web y Arquetipos solo se consulta.
- `TrainingStore::forAthlete()`, `PlanService` y `EvaluationService` coordinan cambios versionados. Conservar historial y FKs restrictivas al retirar rutinas y asignaciones.
- `CoreSchemaUpgrade`, SQL MySQL y `tests/schema.sql` deben evolucionar juntos. El inicializador se importa solo en una base vacía.
- `AdminController` y `config/admin.php` afectan múltiples módulos. El Resumen incluye actividades de demostración y permite filtrar a datos reales. El motor mantiene el origen `isDemo`.

## Trabajo futuro

1. Proponer un plan breve para cambios grandes y mantener compatibilidad con rutas y datos existentes.
2. Actualizar `ARCHITECTURE.md` al cambiar entidades, roles o flujos principales.
3. Verificar permisos cruzados, escrituras relacionadas y recuperación ante reintentos. Probar en el motor de destino cuando cambie el esquema.
