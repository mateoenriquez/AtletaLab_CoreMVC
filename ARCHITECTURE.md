# Arquitectura de AtletaLab

Core de la primera versión. Revisión del Avance 3 del 12 de diciembre de 2026. Las rutas son relativas a la raíz.

## 1. Core Técnico y Arquitectura General

AtletaLab gestiona planes y calcula cumplimiento por ejercicio (PER), fatiga y tonelaje a partir de series. Evalúa semanas completas, propone progresión, descarga o retorno y ordena plantillas históricas por IEH. TRAINER fija las autorizaciones y atiende excepciones. `CoreTickCommand` guarda evaluaciones y publica ajustes preautorizados mediante `EvaluationService::process()`. El retiro preserva sesiones, evaluaciones y decisiones.

| Componente | Versión y evidencia |
| --- | --- |
| PHP | ≥8.2, plataforma Composer 8.2.0. `composer.json` |
| CakePHP y Authentication | 5.2.16 y 3.3.7. `composer.lock` |
| Persistencia | PDO MySQL, InnoDB, utf8mb4. DDL declara MySQL ≥8.0.16 o MariaDB ≥10.6. `config/app.php` y `config/schema/atletalab.sql` |
| Frontend | Plantillas PHP, JavaScript nativo y Dart Sass 1.108.2. BEM en componentes nuevos. `package-lock.json`, `assets/scss/` y `webroot/js/` |
| Pruebas | PHPUnit 10.5.66 y SQLite en memoria. `composer.lock` y `tests/bootstrap.php` |

Monolito MVC renderizado en servidor. ADMIN usa `AdminController`, metadata de `config/admin.php` y Cake ORM. El Core delega en servicios. `TrainingEngine` calcula y `TrainingStore` persiste con consultas parametrizadas y transacciones de Cake Database. Ambos caminos comparten la conexión `default`.

### Fuentes del primer progreso y su precedencia

Los documentos del primer progreso se conservan en el respaldo local. La siguiente tabla registra las referencias que se usaron durante el diseño.

| Fuente | Original aportado por el usuario | Localización y alcance |
| --- | --- | --- |
| **PDF-P1** | `S4_CoreMVC_Documentación.pdf` | 10 páginas: descripción/Core pp. 3–5; alcance por rol pp. 5–6; ER p. 6; UML p. 7; casos de uso p. 8; actividades p. 9; wireframe p. 10. |
| **BPMN-P1** | `BPMNProcess1!BPMNDiagram1_3.jpg` | Proceso con carriles Entrenador, Atleta, Sistema y Administrador; corresponde al diseño de PDF-P1 p. 9. |
| **UML-P1** | `DiagramClass!CoreMVC_ClassDiagram_1.jpg` | Ocho clases, métodos de dominio y enumeraciones; diseño de PDF-P1 p. 7. |
| **ER-P1** | `DiagramER!CoreMVC_ERDiagram_0.jpg` | Ocho tablas, claves, tipos y relaciones; diseño de PDF-P1 p. 6. |
| **UC-P1** | `UseCaseDiagram!CoreMVC_UseCaseDiagram_2.jpg` | Capacidades de tres actores, evaluación, filtros, aprobación y recomendación; diseño de PDF-P1 p. 8. |

El código y el DDL inspeccionados describen el estado actual. La sección 8 reúne las decisiones acordadas para la primera versión y prevalece sobre el PDF, el wireframe, los diagramas y Gemini donde difieran. Los ejemplos del wireframe son referencia de interfaz.

El usuario añadió una `propuesta de Gemini` sobre RPE/RIR, e1RM, doble progresión y estancamiento. Se revisó como referencia técnica. Las decisiones derivadas y sus diferencias con el primer progreso están en la sección 8.

## 2. Estructura del Proyecto y Puntos de Entrada

| Ruta | Responsabilidad |
| --- | --- |
| `webroot/index.php` | Entrada HTTP y ejecución de `Application`. El `index.php` de raíz delega en ella. |
| `src/Application.php` | `bootstrap()` carga Authentication. `middleware()` añade errores, routing, body parser, CSRF, límite de login, autenticación y cabeceras. |
| `config/bootstrap.php` y `config/app.php` | Configuración de locale, cachés y conexión por entorno o `config/app_local.php`. |
| `config/routes.php` | Rutas explícitas con `DashedRoute` y métodos restringidos. |
| `src/Controller/` y `src/Model/` | Acceso, CRUD, controladores por rol y modelos de las ocho tablas originales. `AppTable` centraliza reglas del ORM. |
| `src/Service/` | Calendario, validación y persistencia versionada, motor y semillas. |
| `templates/{Trainer,Athlete,TrainingAdmin,Training}/` | Interfaces por rol, layout `training` y componentes comunes bajo `templates/element/Training/`. |
| `assets/scss/` / `webroot/css/` | `atletalab.scss` compila a `atletalab.css`. `_legacy.scss` conserva estilos del panel ADMIN. |
| `bin/cake.php` y `src/Command/` | Runner CLI para `admin_password`, `core_upgrade`, `core_demo`, `core_tick` y `account_inbox`. `bin/setup.php` crea la configuración inicial. |
| `config/schema/atletalab.sql` y `tests/schema.sql` | Esquema MySQL de instalación vacía y espejo SQLite para pruebas. |

`/users/login` permite GET/POST, `/users/logout` exige POST y las áreas operativas comienzan en `/trainer`, `/athlete` y `/training-audit`. ADMIN conserva el dashboard `/` y los recursos registrados en `config/admin.php`. Los tres selectores JSON de ADMIN pasan por `ExercisesController::byMuscleGroup()`, `UsersController::athletesByArchetype()` y `RoutineExercisesController::byRoutine()`. `AppController::json()` responde con `data` o `error`.

### Respaldo previo a la implementación

El respaldo de archivos previo a la implementación y sus manifiestos se conservan fuera del repositorio. Para actualizar una instalación con datos, se debe respaldar y verificar la base por separado. [Migración y despliegue](README.md#migración-y-despliegue)

## 3. Roles, Permisos y Seguridad

`Application::getAuthenticationService()` registra Authentication.Session y Authentication.Form. `User::_setPassword()` usa bcrypt. `UsersController::login()` redirige por rol y `AppController::beforeFilter()` comprueba el rol vigente de BD y `AREA_ROLE` en cada petición. Un cruce entre áreas devuelve 403 y un recurso fuera de alcance dentro del área devuelve 404. HTML sin sesión redirige a login y JSON protegido devuelve 401.

| Rol | Entrada | Capacidades |
| --- | --- | --- |
| ADMIN | `/` y `/training-audit` | Gestiona cuentas y catálogos. Asigna o reasigna responsable, audita a cualquier atleta, crea y edita sus planes y retira rutinas o asignaciones. |
| TRAINER | `/trainer` | Publica, cierra y retira rutinas de sus atletas. Configura la automatización y revisa retornos, alertas, propuestas y correcciones desde la bandeja. |
| ATHLETE | `/athlete` | Crea rutinas personales y edita las que inició. Consulta sus planes e historial, registra series propias y solicita correcciones de semanas cerradas. |
| Otros códigos | `/users/login` | Acceso de negocio bloqueado. |

`TrainingStore::athlete()/routine()` y `SessionService::get()` acotan registros al titular o entrenador actual. `TrainingStore::assignTrainer()` valida roles y audita el cambio. `UsersController::validateForm()` protege el rol del ADMIN en uso y `UsersTable::buildRules()` protege relaciones vigentes. `LoginThrottleMiddleware` limita POST de login por IP. `Application::middleware()` aplica CSRF y `APP_HTTPS` gobierna las cookies seguras y HSTS.

`AccountController::index()` comparte `/mi-cuenta` entre los tres roles autenticados. Permite guardar el usuario y la foto de perfil directamente y verifica los cambios de contraseña contra el correo registrado. Nombre y apellido se administran en Usuarios. `AccountController::recover()` es público y devuelve el mismo mensaje para correos válidos conocidos y desconocidos. `AccountCodes` enlaza el código a su solicitud, limita su vigencia y registra la huella y los intentos. Tras verificar el código, el cambio de contraseña y la invalidación de códigos se guardan de forma atómica. Una edición administrativa del correo o la contraseña también revoca los códigos de la cuenta. `AppController` comprueba `users.credentialVersion` y revoca sesiones anteriores. `AccountMail` usa `tmp/mailbox` para URLs de loopback o SMTP por TLS cuando se configura. La pantalla local muestra el comando para consultar la bandeja por CLI.

`/registro` y `/registro/verificar` permiten el alta pública de atletas. El servidor fija el rol `ATHLETE`. `AthleteRegistration` conserva el hash de la contraseña y la huella del código mientras el alta está pendiente. La verificación se liga a la sesión que solicitó el código y crea la cuenta y su evaluación inicial en una transacción. Los POST de registro pasan por CSRF y el límite por IP. `REGISTRATION_DEMO` permite clasificar altas `@atletalab.test` como sintéticas solo con la bandeja local activa.

`ProfilePhoto` valida tamaño, formato real y dimensiones antes de decodificar y recortar con GD. `AccountPhotos` guarda la miniatura PNG y su versión en una transacción. `GET /mi-cuenta/foto` sirve la foto del titular autenticado con tipo fijo y caché privada deshabilitada. La barra y el panel de cuenta comparten el avatar y usan la inicial del nombre cuando falta la foto.

`templates/element/App/shell.php` comparte avatar, navegación y cierre de sesión. ADMIN tiene Resumen, Seguimiento, Rutinas, Ejercicios y Configuración con Usuarios, Arquetipos y Objetivos. El router expone Arquetipos de solo lectura y mantiene Roles como catálogo interno. Ejercicios asignados y registros anteriores se consultan desde su contexto.

`config/guides/` define bienvenida, recorrido y pasos por pantalla para cada rol. `templates/element/App/guide.php` construye los enlaces del recorrido con la misma navegación que renderiza el layout. `guide.js` ofrece la bienvenida en la primera visita al inicio y almacena el paso, la omisión y la finalización en el navegador por cuenta y rol. La guía de pantalla usa un diálogo que deja los controles de la aplicación accesibles. Las guías usan las rutas y permisos existentes y carecen de escrituras en la base.

`TrainingController::exercises()/exercise()` añade la biblioteca de solo lectura al menú de TRAINER y ATHLETE. El entrenador elige entre sus atletas asignados y se comprueba el alcance en servidor. El atleta consulta sus propias sesiones. `ExerciseCatalog` combina los ejercicios persistidos con `config/exercise_catalog.php` para las imágenes y los músculos principales. `ExerciseHistory::forAthlete()` calcula carga máxima real y volumen por sesión con las series de trabajo de la última revisión. Los registros agregados anteriores muestran su carga guardada en un gráfico separado y conservan sus valores originales. El resumen de rutina agrega las series planificadas según el músculo principal de cada asignación.

`DashboardController::index()` incluye la demostración en el Resumen y etiqueta sus registros recientes. `?demo=0` filtra métricas y listados a datos reales. Las tarjetas enlazan a Seguimiento y Rutinas con el mismo alcance. La exclusión de muestras en el motor de recomendaciones sigue basada en `isDemo`. El listado ADMIN de Ejercicios reusa las imágenes de `ExerciseCatalog`, igual que el editor común.

`TrainingAdminController::index()` pagina Seguimiento por estado de asignación, apellido, nombre e identificador y conserva sus filtros. Su detalle de evaluación permite consultar la decisión del entrenador y las plantillas compatibles en el mismo alcance histórico y de origen que usa TRAINER.

`TrainerController::evaluations()` lista atletas asignados, arquetipo, objetivo y rutina vigente. `weeklyReview()` comprueba el alcance y consulta `EvaluationService::preview()`. `TrainingEngine::evaluate()` calcula el PER de la rutina seleccionada y desglosa sesiones, tonelaje y fatiga entre esta y las demás rutinas del atleta con el mismo origen `isDemo`. La vista relaciona ambos resultados y muestra señales simultáneas. `TrainerController::index()` usa `CoachQueue` para ordenar retornos, alertas y propuestas vigentes. Registrar una decisión crea una fila en `training_attention` para esa versión de evaluación.

`/trainer/demo` está disponible con cualquier cuenta TRAINER. `CoreDemoLab` ejecuta el motor sobre ocho escenarios ficticios. `TrainerController::demo()` guarda las decisiones de simulación por cuenta y caso en la sesión HTTP. El reinicio elimina la decisión simulada.

## 4. Modelo de Datos y Gestión de Estado

| Tablas | Relaciones y estado |
| --- | --- |
| `roles`, `users` | Usuario con rol obligatorio y arquetipo opcional, email único, alias opcional único, versión de foto, hash, versión de credenciales e indicador de demostración. |
| `account_email_codes` | Una solicitud vigente por usuario y propósito, con selector, huella, vencimiento y número de intentos. |
| `account_avatar_photos` | Una miniatura PNG por usuario, con eliminación en cascada al borrar la cuenta. |
| `athlete_registrations` | Una solicitud pendiente por correo con datos validados, hash bcrypt y una huella de verificación que vence. |
| `athlete_intakes` | Evaluación inicial vinculada al atleta. Conserva la sugerencia de arquetipo, el objetivo, las respuestas y los datos de revisión del entrenador. |
| `archetypes`, `objectives`, `exercises` | Catálogos de parámetros de progresión, umbrales, metas y coeficientes. Sus validaciones viven en las clases Table. |
| `routines`, `routine_exercises` | Rutina con atleta, entrenador original opcional, objetivo y plantilla. Cada asignación referencia rutina y ejercicio. Guardan prescripción y retiro. La rutina conserva estado y resultado de cierre. |
| `workout_logs` | Resumen heredado por asignación con series, peso, reps, RPE y fecha. Consulta de solo lectura. |
| `trainer_responsibilities`, `responsibility_events` | Responsabilidad operativa por atleta y auditoría con actor, motivo y fecha. |
| `program_templates`, `program_versions` | Estructura por familia `code`, versión y perfil. `isShared` habilita su reutilización. Snapshot del plan con pesos personales, fase, fecha efectiva y autorizaciones acotadas. |
| `program_drafts` | Un borrador de plantilla por atleta, con autor, fecha y pesos parciales. TRAINER puede retomarlo en la ficha del atleta. Se retira al publicar la misma plantilla. |
| `training_sessions`, `training_revisions`, `training_corrections` | Identidad de sesión, clave de reintento y propietario. Revisión por serie con plan y autor. Solicitudes y decisiones de semanas cerradas. |
| `training_evaluations`, `training_approvals` | Evaluación por semana, versión y huella de entradas. Aprobación única con autor y plan aplicado. |
| `training_attention` | Decisión del entrenador por versión de evaluación, con autor, fecha y observación. |
| `schema_changes` | Registro de actualizaciones aplicadas por CLI, con marca UTC. |

`PlanService::retire()/retireAssignment()` registra retiro, autor y motivo. Las FKs restrictivas del DDL protegen las filas históricas. `TrainingStore::forAthlete()` bloquea la fila del atleta en MySQL al iniciar la mutación. `CoreSchemaUpgrade::run()` y `core_demo` serializan cambios de mantenimiento por base. La actualización infiere el responsable si el vínculo activo es inequívoco y etiqueta ejemplos reconocibles con una firma de identidad de las semillas y una comprobación del historial. Las cuentas nuevas de ejemplo se crean con un valor de contraseña inutilizable. `TrainingDemo::seed()` genera datos sintéticos excluidos de métricas reales.

### Relaciones principales del esquema actual

```mermaid
erDiagram
    roles ||--o{ users : rol
    archetypes o|--o{ users : perfil
    users ||--o| trainer_responsibilities : atleta
    users ||--o{ trainer_responsibilities : entrenador
    users ||--o{ responsibility_events : atleta
    users ||--o{ account_email_codes : titular
    users ||--o| account_avatar_photos : foto
    archetypes ||--o{ program_templates : arquetipo
    objectives ||--o{ program_templates : objetivo
    program_templates o|--o{ routines : estructura
    users ||--o| program_drafts : atleta
    program_templates ||--o{ program_drafts : estructura
    users ||--o{ routines : atleta
    objectives ||--o{ routines : objetivo
    routines ||--o{ routine_exercises : asigna
    exercises ||--o{ routine_exercises : ejercicio
    routine_exercises ||--o{ workout_logs : resumen_heredado
    routines ||--o{ program_versions : versiones
    routines ||--o{ training_sessions : sesiones
    training_sessions ||--o{ training_revisions : revisiones
    program_versions ||--o{ training_revisions : prescripcion
    routines ||--o{ training_corrections : solicitudes
    training_sessions o|--o{ training_corrections : sesion
    routines ||--o{ training_evaluations : semanas
    training_evaluations ||--o| training_approvals : publica
    training_evaluations ||--o| training_attention : revision
    program_versions ||--o{ training_approvals : resultado
```

El DDL detalla también las FKs de autoría y las referencias de las correcciones a la versión del plan y a la revisión de origen. La revisión inicial se guarda en la misma transacción que la sesión. Los índices de fechas cubren versiones por rutina y vigencia, sesiones por atleta y fecha y correcciones por atleta y estado.

`TrainingCalendar` interpreta las fechas en `America/Guayaquil` y convierte la persistencia a UTC. `TrainingController::sessionHistory()` filtra sesiones por fechas locales y `TrainingEngine::totals()` agrega revisiones vigentes. La identidad vive en Authentication.Session. `config/app.php` define cachés en disco. El frontend conserva estado local por formulario.

`program_versions.snapshot.items[].day` guarda el día ISO de una asignación programada y `snapshot.days` puede darle un nombre. `PlanService::publish()` valida que el calendario cubra todas las asignaciones del plan y guarda la jornada como parte de la identidad del ejercicio en plantillas y progresión. `SessionService` consulta la versión efectiva y valida qué ejercicios se podían registrar ese día. `TrainingEngine::evaluate()` cuenta como esperadas las asignaciones programadas durante su propia vigencia en la semana. Las versiones antiguas sin día siguen disponibles en todas las fechas. `WeeklyDemo` agrega planes y registros sintéticos usando `config/weekly_demo.php` y archiva los ejemplos que sustituye con el historial enlazado.

### Contraste de UML/ER previos con la implementación

Los ocho conceptos de UML-P1/ER-P1 corresponden a las ocho entidades actuales, pero los diagramas no son DDL ejecutado ni clases PHP existentes. En particular:

| Diseño previo y elemento | Implementación comprobada | Consecuencia para una extensión |
| --- | --- | --- |
| UML-P1: cada User tiene un Archetype; ER-P1 dibuja esa relación sin explicitar nulabilidad. | `config/schema/atletalab.sql -> users.archetypeId INT NULL`; `UsersTable::validationDefault()` y `CoreValidationTest::testNullableArchetypeIsAllowed()` permiten vacío. | Definir obligatoriedad por rol, especialmente para ejecutar el motor; no exigir arquetipo deportivo a ADMIN/TRAINER por copiar una multiplicidad. |
| UML-P1: composición Routine -> RoutineExercise con **1..*** hijos. | `RoutinesTable::buildRules()` no exige hijos; `AdminController::form()` guarda con `associated=[]` y las asignaciones se crean aparte. | Actualmente se permiten rutinas vacías. Definir borrador/activación o validación de evaluación; no bloquear el alta del padre antes de poder agregar hijos sin diseñar ese flujo. |
| UML-P1: `Routine.items`, `RoutineExercise.logs`. | Asociaciones `RoutinesTable::initialize() -> hasMany('RoutineExercises')` y `RoutineExercisesTable::initialize() -> hasMany('WorkoutLogs')`. | Son nombres de diseño; mantener los aliases reales y sus propiedades Cake al consultar. |
| ER-P1: UNIQUE en `Objectives.name` y `exercises.name`. | DDL y `ObjectivesTable::buildRules()` / `ExercisesTable::buildRules()` solo hacen único `code`; `name` no es único. | Decidir si incorporar restricción y cómo tratar duplicados existentes; no documentarla como vigente. |
| ER-P1: `targetsSets/targetsReps`, `firstname/lastname`, tabla `Objectives`. | SQL/entidades usan `targetSets/targetReps`, `firstName/lastName`, `objectives`. | Mapear esas diferencias/erratas; no renombrar campos reales por el dibujo. UML-P1 usa `targetSets/targetReps`, coincidiendo con código. |
| UML-P1: enums ingleses `Active/Deload/Stagnant/Completed` y `Chest/Back/Legs/Shoulders/Arms/Core`. | ER-P1, `RoutinesTable::STATUSES`, `ExercisesTable::MUSCLE_GROUPS` y ENUM SQL usan español. No existen enums PHP de esos nombres. | Mantener el mapeo de etiquetas, sin mezclar valores persistidos. |
| UML-P1 usa `float`; ER-P1 indica DECIMAL. | `config/schema/atletalab.sql` usa DECIMAL con las precisiones del ER para porcentajes, umbral, RPE, coeficiente, cargas y efectividad. | Un tipo UML no autoriza cambiar almacenamiento a coma flotante; definir precisión/redondeo de cálculos. |

**Operaciones diseñadas, ausentes del código** (UML-P1; contraste con `src/Model/Entity/User.php`, `Routine.php`, `RoutineExercise.php` y clases Table asociadas):

| Clase del UML | Métodos previstos |
| --- | --- |
| `User` | `calculateGlobalFatigue(): float`; `evaluateProgression(): ProgressionReport`. |
| `Routine` | `requiresDeload(): bool`; `calculateTotalTonnage(): float`; `generateWeeklyProjection(): float`; `recommendBestPractice(archetype: Archetype, objective: Objective): Routine`. |
| `RoutineExercise` | `hasStagnation(): bool`; `calculateExerciseFatigue(): float`; `calculateNextWeight(archetype: Archetype): float`. |

`ProgressionReport` tampoco está implementado. Estos nombres sirven como contratos conceptuales del diseño original; su futura ubicación en servicios o entidades debe decidirse al adaptar el Core al MVC actual, no afirmarse como API disponible. Aunque UML-P1/UC-P1 requieren tonelaje, el PDF no da su fórmula explícita; no atribuirle una sin distinguir propuesta.

## 5. Flujos Críticos End-to-End

### Alta y primer plan del atleta

1. El cuestionario sugiere Adaptación inicial si hay menos de seis meses de experiencia o menos de dos sesiones por semana. Con 24 meses o más y al menos tres sesiones sugiere Rendimiento avanzado. Los demás casos quedan en Progresión sostenida. El atleta elige un objetivo del catálogo.
2. Tras verificar el correo, el atleta aparece en **Seguimiento** para que ADMIN le asigne un responsable. El entrenador revisa la evaluación inicial y puede corregir el arquetipo vigente. La sugerencia original se conserva.
3. Para el primer plan, el editor muestra el objetivo declarado y busca versiones compartidas compatibles con el arquetipo vigente y el origen. Cuando hay evidencia suficiente propone una plantilla del ranking. Si falta evidencia, ofrece una estructura base que puede revisar el entrenador. La publicación del primer plan requiere la revisión del entrenador responsable y las cargas validadas por ejercicio.
4. Los registros por serie se comparan con la prescripción vigente. El cierre del entrenador incorpora los resultados que cumplen las reglas históricas de la sección 8. Un atleta posterior con el mismo perfil puede recibir una recomendación actualizada para esa versión compartida.

### Publicar un plan

1. `UsersController::login()` redirige al área del rol autenticado.
2. Los tres accesos de Rutinas desembocan en `TrainingController::routineForm()` y `templates/Training/routine_form.php`. ADMIN selecciona cualquier atleta en `/routines/add`. TRAINER selecciona uno asignado en `/trainer/routines/add` o parte de su ficha. ATHLETE crea para su propia cuenta en `/athlete/routines/add`.
3. `PlanService::publish()` verifica el rol vigente y el alcance en la transacción. Para editar como ATHLETE, el autor de la primera versión debe ser el atleta. La aprobación de cargas continúa en Evaluaciones y el editor verifica la versión esperada y bloquea modificaciones durante descarga.
4. `PlanService::publish()` valida objetivo, arquetipo, series, repeticiones, cargas y calendario. Conserva el historial y guarda la identidad del autor en la nueva versión. El entrenador original se toma de `trainer_responsibilities` al crear y puede quedar vacío.

### Registrar y corregir sesiones

1. `AthleteController::capture()` verifica la rutina propia y `SessionService::planFor()` resuelve el plan vigente al entrenar. `templates/Athlete/capture.php` y `webroot/js/training.js` presentan la captura.
2. `TrainingInput` valida fechas, series y pesos. `SessionService::capture()` guarda sesión y revisión, o abre solicitud para una fecha tardía.
3. `AthleteController::correct()` conserva revisiones. `TrainerController::correction()` usa `SessionService::review()` para resolver cambios de semanas cerradas y recalcular evaluaciones afectadas.
4. `AthleteController::history()`, `TrainerController::athlete()` y `TrainingAdminController::athlete()` permiten consultar el resultado desde cada alcance.

### Evaluar, recomendar y aprobar

1. `POST /trainer/routines/{id}/evaluate` exige semana terminada mediante `TrainingCalendar::weekInput()`. `EvaluationService::evaluate()` carga planes y sesiones vigentes.
2. `TrainingEngine::evaluate()` calcula cobertura, PER, fatiga, tonelaje y propuestas. `EvaluationService` conserva versiones y reutiliza entradas idénticas.
3. `TrainingController::evaluationRecommendations()` solicita el ranking en caso de PER deficiente o bajo petición. `RecommendationService::ranked()` carga las plantillas y sus ejecuciones por perfil y origen en dos consultas. La vista ADMIN muestra el ranking y la decisión registrada. TRAINER puede reutilizar una plantilla.
4. `TrainerController::approve()` llama `EvaluationService::approve()`. Comprueba vigencia y alcance y guarda la decisión y la nueva prescripción. El seguimiento admite señales sin cambio de carga. El retorno exige los pesos previos guardados en el snapshot.

## 6. Guía de Extensión

1. Para ADMIN, registrar el recurso o campo en `config/admin.php`, Table, entidad y rutas. Reusar `templates/element/Admin/`.
2. Para acciones deportivas, delimitar rol, recurso y método en controladores. Validar con `TrainingInput`, calcular con `TrainingEngine` y usar `TrainingStore::forAthlete()` para escrituras coordinadas.
3. Al cambiar persistencia, actualizar DDL nuevo, `CoreSchemaUpgrade`, esquema SQLite y pruebas. Probar también con datos de una instalación anterior.
4. Extender las plantillas por rol. Usar BEM para estilos nuevos y compilar con `npm run build:css`. Revisar los formularios en móvil y escritorio.
5. Verificar éxito, validación, acceso cruzado y persistencia. Para cambios de carga, incluir reintento, revisión posterior y comparabilidad.

### Diagramas originales preservados

Los diagramas del primer progreso se conservan en el respaldo local como referencia del diseño inicial.

- ER-P1: modelo relacional diseñado

- UML-P1: clases y operaciones de dominio previstas

- UC-P1: actores y casos de uso previstos

- BPMN-P1: ciclo de evaluación, recomendaciones y aplicación

## 7. Deuda Técnica, Acoplamiento y Zonas Frágiles

| Zona | Riesgo |
| --- | --- |
| `PlanService::publish()`, `TrainingEngine::evaluate()` y `EvaluationService::approve()` | Un cambio de snapshots o fechas efectivas altera comparabilidad y recálculo. |
| `TrainingStore::forAthlete()`, `SessionService` | Preservar bloqueo, revisión vigente e idempotencia al cruzar acciones simultáneas. |
| `AppController` y alcance en `TrainingStore` | Cada ruta nueva requiere los mismos límites en lectura, formularios y agregados. |
| `CoreSchemaUpgrade` y ambos esquemas | SQLite no reproduce DDL, ENUM y todos los CHECK de MySQL. |
| `AdminController` y metadata | Cambiar una convención común afecta varios módulos y vistas. |
| `LoginThrottleMiddleware::consumeAttempt()` | La caché de archivos comparte el límite de IP detrás de NAT. |

Pruebas en `tests/TestCase/Service/CoreWorkflowTest.php` y `tests/TestCase/Controller/TrainingFlowTest.php`. `TestDatabase::reset()` exige SQLite aislada. La verificación del esquema y del despliegue local en MySQL se registra en [Avance 3](docs/AVANCE_3.md).

## 8. Dudas, Ambigüedades y Decisiones de Diseño

- La evaluación accionable se solicita para semanas terminadas. Los rangos libres muestran totales de sesiones versionadas y los registros heredados conservan su granularidad.
- El ranking requiere evidencia compatible de otros tres atletas. Los datos sintéticos tienen su propio alcance. TRAINER prescribe los pesos iniciales del nuevo atleta.
- Las relaciones históricas ambiguas se asignan en `/training-audit`. El respaldo de archivos carece de dump de BD externa.
- Los diagramas modelan cálculos como métodos de entidades. El código los ubica en `src/Service/`.

### Reglas de la primera versión acordadas

El usuario pidió cerrar los siete puntos con las propuestas de la revisión. Esta sección rige la implementación futura cuando el primer progreso, el wireframe o el documento de Gemini difieran. Los detalles operativos se fijan aquí como valores iniciales y decisiones de diseño. Las secciones 2 a 5 describen el repositorio actual.

#### 1. Meta flexible y PER

- El entrenador elige `targetReps` dentro del rango del objetivo y aprueba peso y número de series por asignación. Cada cambio de meta, carga o parámetros crea una versión del plan. Se conserva la meta al subir el peso salvo cambio explícito. Un atleta puede lograr 10 repeticiones a la carga anterior, progresar a 12 y volver a tener meta de 10 al aprobar una carga mayor.
- Para una ejecución comparable al peso aprobado, contar las series de trabajo en orden hasta el número planificado. Por cada una, contar como máximo las repeticiones meta. Las series planificadas pendientes y los intentos registrados con cero repeticiones aportan cero en su posición. El cumplimiento es `100 × suma(reps de cada serie limitadas a su meta) / (series meta × reps meta)`. Una ejecución registrada con cero series aporta cero. Una ejecución sin registro es evidencia ausente. Las series y repeticiones adicionales se presentan como progreso por separado.
- Promediar los registros de cada asignación y después las asignaciones con igual peso. Mostrar dos decimales y usar la precisión completa para las decisiones. Para `3 × 10`, `3 × 8` da 80%, `2 × 10` da 66,67%, y `3 × 12` da 100%. Las series `10, 10, 8` dan 93,33%. Cada asignación prevista durante el periodo debe contar con al menos una ejecución comparable para que el PER se considere completo. Si hay algunas asignaciones con datos, mostrar PER parcial y cobertura. Con cero asignaciones evaluables, mostrar «Sin datos».
- Usar `Objectives.minSuccessRate` como umbral de éxito. Incorporar un umbral configurable de deficiencia por objetivo, estrictamente menor que el de éxito. Inicializarlo con el menor de 50% y el umbral de éxito menos un punto porcentual. Una evaluación completa con PER estrictamente inferior a ese valor activa la búsqueda de otra rutina. Un PER parcial queda disponible para consulta. El e1RM, RIR, duración y sus fórmulas se reservan para una fase posterior. RPE mide esfuerzo e IF mide la fatiga según el modelo del proyecto.

#### 2. Progresión, mantenimiento y estancamiento

- Comparar registros normales de la misma asignación y prescripción de trabajo. Usar la carga aprobada como base, con igualdad según el valor decimal registrado. Excluir descargas y registros anulados. Un intento normal a otra carga, o con datos inciertos, interrumpe la secuencia comparable. Una nueva prescripción inicia otra secuencia.
- Sugerir aumento tras dos ejecuciones consecutivas que completan todas las series y alcanzan la meta en cada una, con RPE de trabajo igual o inferior al límite del arquetipo y menor que 9,5. Para emitir propuestas en una evaluación semanal, la última ejecución que respalda la propuesta debe caer en esa semana. Calcular `peso_aprobado × (1 + incPercentage/100)` a centésimas de kg. El entrenador elige la carga aplicable según el equipo y la confirma. Mostrar revisión manual si la carga base es cero, si el redondeo o el límite del campo impiden proponer un aumento efectivo o si el equipo carece de una carga disponible.
- Confirmar estancamiento cuando hay 3 fallos consecutivos en inicial, 4 en intermedio o 6 en avanzado, con la meta incompleta y RPE de al menos 9,5 en cada ejecución. Los recuentos son parámetros editables del arquetipo. La ventana puede atravesar semanas. Si entre el primer y el último intento aumenta el total de repeticiones con las mismas series y sin aumento de RPE, o si el RPE baja al menos 0,5 con la misma carga, series y repeticiones, mantener en observación. Para cada asignación con estancamiento confirmado, aplicar `cumplimiento × (1 - stagnationPenalty/100)` únicamente al diagnóstico de esa asignación. El PER y el IEH conservan el cumplimiento original.
- Cuando los criterios de aumento o estancamiento no se cumplan, mantener la prescripción y mostrar el motivo observado. En una ejecución abierta, mostrar En Descarga durante el periodo aprobado, Estancada si hay algún diagnóstico vigente confirmado y Activa en el resto de casos. El entrenador cierra la ejecución con fecha y motivo. Completada corresponde a un cierre exitoso. Los demás cierres muestran su motivo y también ponen fin al registro de sesiones en esa ejecución. El retiro de la lista activa es independiente del resultado de cierre.

#### 3. Sesión, evaluación semanal y fatiga

- Registrar la fecha real y el orden de ejecución en una sesión del atleta, aparte de la fecha de captura. Asociar cada asignación a un único registro vigente dentro de la sesión. Capturar series individuales con peso, reps y distinción entre trabajo y calentamiento, más el RPE global del ejercicio en esa sesión. Un ejercicio puede aparecer en varias asignaciones planificadas. Cada una se registra y evalúa por su propia identidad. Los intentos a un peso diferente aportan a la fatiga, aunque queden fuera del PER comparable. Las series de calentamiento quedan fuera de los cálculos de trabajo.
- Evaluar la semana local completa de lunes a domingo en `America/Guayaquil`. El comando `core_tick` guarda la última semana cerrada y también existe consulta a demanda. Los timestamps se guardan en UTC. El umbral de fatiga se aplica a semanas completas. Para cada ejercicio registrado, `IF = RPE del ejercicio × series de trabajo con al menos una repetición × coeficiente`. El ratio semanal es `suma de IF vigentes / maxFatigueThreshold`, con el umbral congelado para el periodo. El tonelaje suma `peso en kg × repeticiones` de las series de trabajo.
- Con ratio `>= 1`, pausar sugerencias de aumento. Recomendar descarga si las dos semanas previas son normales y la más reciente tiene una mejora documentada. Usar el último registro de la asignación en cada semana y exigir que ambos sean comparables. A igual peso aprobado, cuenta hacer más repeticiones en el mismo número de series a ese peso sin subir el RPE. También cuenta cumplir la misma meta a una carga aprobada mayor con RPE controlado. Si falta evidencia o ninguna carga admite una reducción efectiva a centésimas, conservar el plan y mostrar alerta. Una alerta puede aparecer con PER parcial y coexistir con la sugerencia de cambio de rutina.
- El entrenador confirma el peso de descarga calculado como `peso base × (1 - deloadPercentage/100)`. Tras siete días exactos, `EvaluationService::returnDue()` habilita el retorno con o sin sesiones. `returnPlan()` publica los pesos previos y verifica la versión esperada. Al aprobar la descarga, el entrenador puede autorizar que `core_tick` publique dicho retorno al vencer o revocar esa autorización desde la rutina. Durante la descarga se excluyen sus registros de las secuencias de progresión y estancamiento.

#### 4. Historial de plantillas y recomendaciones

- Agrupar ejecuciones por **versión de plantilla**, arquetipo y objetivo que regían al iniciar. Excluir del ranking las ejecuciones del atleta destinatario. Un atleta necesita arquetipo, un entrenador asignado y al menos una asignación de ejercicio para activar una rutina evaluable. Congelar esos vínculos y parámetros en el contexto histórico de cada ejecución y evaluación. Los cambios de catálogo o asignación rigen hacia adelante.
- `PlanService::resolveTemplate()` comparte la estructura cuando TRAINER indica un nombre público. Conserva la versión si solo cambian los pesos y usa otra versión cuando cambia la estructura. Una semana con varias estructuras queda fuera del PER histórico de una sola plantilla. `RecommendationService::ranked()` ofrece plantillas compartidas compatibles y mantiene separados los datos reales y de prueba.
- Para cada plantilla y perfil, promediar un PER final completo y comparable por ejecución elegible. Usar la semana elegible más reciente anterior a la semana del cierre, con PER completo, fase normal durante todo el periodo y una sola estructura para el ranking. Contar como abandono por fatiga únicamente un cierre que el entrenador haya registrado con ese motivo explícito. El denominador de abandono incluye todas las ejecuciones cerradas con motivo conocido. Retirar del listado, estancarse o seguir en curso son eventos distintos. Mantener por separado los recuentos de ambos componentes.
- Calcular `IEH = 0,6 × PER promedio + 0,4 × (100 - % abandono por fatiga)` cuando cada componente tenga al menos tres atletas distintos. Ordenar por IEH descendente, mostrar empates y mostrar «Historial insuficiente» cuando falten datos. Reconocer una mejor práctica al cierre exitoso con PER completo por encima o igual al umbral de éxito y ratio de fatiga inferior a 1. El ranking considera todas las ejecuciones elegibles, incluidos abandonos válidos. Presentar plantillas y resultados agregados. Las cargas iniciales las valida el entrenador por ejercicio. Mientras falte esa validación, se puede consultar la plantilla y dejar la asignación como borrador.
- Preparar semillas independientes con plantillas y ejecuciones sintéticas, identificadas como demostración y separadas de las estadísticas reales. Cubrir éxito, abandono explícito por fatiga, empate y ausencia de coincidencias. Como control, para PER de 90, 85, 88 y 65 y un abandono en cuatro cierres, el promedio es 82, el abandono es 25% y el IEH es 79,2.

#### 5. Responsables y aprobación

- ADMIN gestiona usuarios, catálogos y planes, asigna o reasigna al entrenador responsable y consulta la auditoría. Cada atleta puede tener un responsable operativo a la vez. TRAINER publica los planes, fija los límites de aumento y revisa excepciones y correcciones. ATHLETE crea y modifica sus planes personales. Las solicitudes tardías de atletas sin entrenador se muestran en el seguimiento administrativo hasta que se asigne un responsable.
- ATHLETE ejecuta y consulta sus planes e historial, registra sus sesiones y solicita correcciones de periodos cerrados. El servidor aplica el alcance por registro en listados, detalle, JSON, estadísticas y mutaciones.
- La reasignación invalida las autorizaciones anteriores mediante el último evento de responsabilidad, incluso si el atleta vuelve con el mismo entrenador. `core_tick` solo publica aumentos con política vigente, cobertura suficiente, cumplimiento del objetivo, fatiga bajo umbral, propuesta dentro del máximo y sin correcciones pendientes ni decisión manual. Los cambios crean una versión de plan con autor y origen de la decisión.

#### 6. Correcciones y retiro con historial

- Para una semana abierta, el atleta puede corregir o anular sus propios registros con motivo. Para una semana cerrada, puede solicitar la corrección, anulación o captura tardía. El entrenador responsable revisa y decide. Mantener el original, la revisión, el motivo y la autoría. Usar la última versión válida en cálculos futuros.
- Después de una corrección aprobada, regenerar con los datos vigentes las evaluaciones existentes del atleta en esa semana por su efecto sobre la fatiga, y las posteriores de la rutina corregida por su efecto sobre las comparaciones. Si la evidencia cambia la semana elegible del cierre, actualizar el resultado histórico conservando las versiones anteriores. Las propuestas pendientes afectadas quedan obsoletas y los ajustes ya aplicados siguen en el historial. Una reversión se maneja mediante una nueva decisión aprobada.
- ADMIN y el TRAINER responsable pueden retirar una rutina. ATHLETE conserva consulta a su historial. El retiro registra fecha y motivo y evita nuevas sesiones sobre esa rutina. Preservar las asignaciones, logs y evaluaciones relacionados. Aplicar la misma protección al retirar una asignación. Eliminar la cascada física en ORM y DDL, y proteger las referencias históricas en la base.

#### 7. Datos existentes y migración

- La actualización conserva IDs, relaciones, valores originales e historial. Los registros antiguos se migran con su origen identificado. La fecha registrada se usa como fecha histórica aproximada únicamente para mostrar el registro cuando se desconoce la fecha real de entrenamiento. No se reconstruyen series, periodos, motivos ni prescripciones que carezcan de respaldo.
- Incluir un registro antiguo en cálculos o ranking únicamente cuando se pueda verificar el contexto que exigen las reglas. Los demás quedan disponibles para consulta. Mantener el SQL de instalación y preparar una actualización separada para bases existentes. Verificar en MySQL/MariaDB sobre una copia con datos. Antes de aplicar en una base con registros reales, respaldar esa base y probar la restauración.
