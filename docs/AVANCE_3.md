# AtletaLab Core MVC · Avance 3

Entrega de Ingeniería Web, UDLA. Revisión del 12 de diciembre de 2026.

## 1. Estado inicial

El checkout local estaba en `cbfe6db` y contenía modificaciones y archivos nuevos de los avances previos. Ya ofrecía tres áreas por rol, planes versionados, registro por serie, correcciones, evaluación semanal, recuperación de cuenta y demostración. Se trabajó sobre ese árbol y se conservaron sus cambios. La referencia académica `6bc2663` existe en GitHub como un commit posterior a la revisión local. Se consultó allí su historial y se usó el código local para establecer la línea base. [Commit de Progreso 2](https://github.com/mateoenriquez/AtletaLab_CoreMVC/commit/6bc26636488e0c3f2d8dbe94a2c4f90f52fc0549)

El PDF original plantea dos flujos centrales. El primero une planificación, captura y ajuste semanal. El segundo reutiliza resultados históricos compatibles mediante IEH. Sus diagramas describen ocho entidades originales. El modelo actual incorpora versiones, responsables, correcciones, aprobaciones y verificación de cuentas. Las reglas acordadas en la sección 8 de la arquitectura gobiernan las diferencias respecto al diseño inicial.

La línea base de `composer check` pasó con **160 pruebas y 597 aserciones**. En este entorno Windows, la capa aislada reportó permisos de lectura incorrectos a PHPUnit. La verificación se ejecutó con acceso local autorizado y el bootstrap de pruebas mantuvo SQLite en memoria.

## 2. Hallazgos y plan priorizado

| Prioridad | Hallazgo comprobado | Trabajo |
| --- | --- | --- |
| P1 | Un código pendiente podía sobrevivir una edición administrativa de las credenciales. La comprobación de la propia cuenta dependía del identificador de ruta sin normalizar. | Revocar códigos y sesiones en la escritura de credenciales, comprobar el ID persistido y reducir los datos de error registrados. |
| P1 | Las semillas iniciales podían aparecer como datos reales y se instalaban con un hash compartido. | Etiquetar el origen al instalar, reconocer solo ejemplos verificables al migrar y exigir habilitación de las cuentas nuevas. |
| P1 | Un PER parcial o una semana con descarga podían desplazar el resultado final elegible. Algunos retornos o ajustes degenerados podían ofrecer una carga inválida. | Validar evidencia completa y pesos exactos, y comprobar reintentos y correcciones con historial. |
| P2 | Algunas alertas sin propuesta quedaban sin control de revisión. Seguimiento cargaba todos los atletas. El menú móvil dependía de JavaScript para ser utilizable. | Exponer seguimiento, paginar, permitir auditoría del ranking y mejorar acceso por teclado. |
| P2 | El editor, el ranking y el panel del atleta repetían consultas. Faltaban índices específicos y evidencia de operaciones en MySQL. | Agrupar consultas, añadir índices, ensayar instalación, migración y automatización y documentar el despliegue. |

## 3. Funcionalidades completadas

- **ADMIN.** Seguimiento pagina y conserva los filtros. La auditoría muestra las observaciones del entrenador y el ranking agregado del perfil histórico. Usuarios permite habilitar cuentas y el resto de catálogos conserva sus permisos.
- **TRAINER.** Las alertas y diagnósticos admiten una observación aunque no propongan pesos. Los retornos desde Evaluaciones muestran la carga histórica como valor fijo. Se mantiene el circuito de publicar planes, autorizar aumentos, aprobar descargas, restaurar pesos y resolver correcciones.
- **ATHLETE.** Entrenar obtiene los últimos planes en lote. La captura e historial conservan peso, repeticiones, RPE y revisiones. Los tres roles pueden saltar al contenido con teclado, abrir y cerrar el menú móvil y navegar con JavaScript desactivado.
- **Operación.** Se validaron la instalación limpia, la actualización de una base heredada, la semilla sintética y el ajuste periódico en una instancia de prueba. El README incluye configuración del sitio, HTTPS, SMTP y la tarea programada.

## 4. Mejoras y changelog

| Área | Cambios de Avance 3 | Archivos principales |
| --- | --- | --- |
| Evaluación | Retorno exacto, tolerancia a límites de carga, comparabilidad y selección del PER final. Recalcular cuando cambia evidencia histórica. | `TrainingEngine.php`, `EvaluationService.php`, `SessionService.php`, `CoreWorkflowTest.php` |
| Consultas | Catálogo por lote, planes vigentes por lote, ranking sin consulta por plantilla y acotación de sesiones cruzadas. | `PlanService.php`, `RecommendationService.php`, `TrainingStore.php`, `AthleteController.php` |
| Seguridad | IDs normalizados, bloqueo de borrado de la cuenta activa, versiones de credenciales concurrentes, revocación de códigos y errores sin datos privados de consulta. | `AdminController.php`, `AccountController.php`, `UsersTable.php`, `AccountCodes.php`, `AccountFlowTest.php`, `AdminFlowTest.php` |
| Datos y operación | Procedencia de semillas, bloqueo de mantenimiento por base, índices y registro de fallos del proceso periódico. | `atletalab.sql`, `CoreSchemaUpgrade.php`, `CoreTickCommand.php`, `TrainingDemo.php`, `WeeklyDemo.php`, `tests/schema.sql`, `SeedDataTest.php` |
| Interfaz | Paginación de Seguimiento, observación sin ajuste, ranking administrativo, foco y navegación móvil. | `TrainingAdminController.php`, `TrainerController.php`, `TrainingController.php`, `templates/TrainingAdmin/`, `templates/Trainer/evaluation.php`, `templates/element/Training/`, `shell.php`, `shell.js`, `_shell.scss`, `atletalab.css`, `TrainingFlowTest.php` |
| Entrega | Instalación, migración, operación, arquitectura, modelo relacional y guion de sustentación. | `README.md`, `ARCHITECTURE.md`, `docs/AVANCE_3.md` |

## 5. Decisiones técnicas

| Regla | Fórmula y alcance |
| --- | --- |
| PER | `100 × suma(min(reps de trabajo, reps meta)) / (series meta × reps meta)`. Se toma el orden hasta las series meta y el peso aprobado. Ejemplo, 10, 10 y 8 frente a 3 × 10 da 93,33%. Se promedian ejecuciones por asignación y luego asignaciones. La cobertura parcial queda visible y excluida de decisiones que requieren PER completo. |
| Fatiga y tonelaje | `IF = RPE global del ejercicio × series de trabajo con reps > 0 × coeficiente`. El ratio divide la suma semanal por el umbral congelado. El tonelaje suma `kg × reps` de cada serie de trabajo. Los calentamientos quedan fuera. Una serie de trabajo con cero repeticiones ocupa su posición de PER y aporta cero a fatiga y tonelaje. |
| Progresión | Dos ejecuciones consecutivas de la misma prescripción cumplen series y reps con RPE dentro del límite y menor de 9,5. El candidato es `peso aprobado × (1 + porcentaje de aumento / 100)`. El cálculo respeta las centésimas y el máximo de carga admitido. Si la propuesta redondeada no supera la base, se mantiene para revisión. |
| Descarga | Con ratio ≥1 se suspenden los aumentos. Para sugerir descarga se exige mejora entre las últimas ejecuciones comparables de las dos semanas normales previas. La propuesta multiplica la base por `1 − porcentaje de descarga / 100`. Si ninguna carga admite reducción queda una alerta. El retorno exige exactamente las cargas previas y habilita una nueva versión al vencer siete días. |
| IEH | `0,6 × PER final promedio + 0,4 × (100 − porcentaje de abandono por fatiga)`. Se fijan mínimos de tres atletas distintos para cada componente, se separa el origen y se excluye al destinatario. Ejemplo, PER de 90, 85, 88 y 65 con un abandono por fatiga en cuatro cierres da 79,2. |

Los pesos se comparan en centésimas de kg y los umbrales se aplican antes de redondear la presentación. Una comparación a la misma carga usa series y repeticiones de ese peso. El tonelaje y la fatiga incluyen el trabajo adicional a otras cargas. Un registro inexistente representa evidencia ausente. Los resúmenes antiguos conservan sus datos originales. El cierre nuevo selecciona la última semana elegible, con cobertura completa y fase normal. Una corrección aprobada puede actualizar el resultado de cierre sin modificar sus versiones previas. Los cierres ya publicados se conservan al actualizar el software.

Los datos actuales permitirían estimar e1RM con peso y repeticiones en algunas series. Falta una medida de proximidad al fallo para decidir cuándo esa estimación sería comparable. RIR requeriría captura explícita por serie ya que el RPE actual es de todo el ejercicio. El Avance 3 conserva el contrato vigente y aplaza ambas métricas. [Reglas del motor](../ARCHITECTURE.md#8-dudas-ambigüedades-y-decisiones-de-diseño)

## 6. Evidencias

| Comprobación | Resultado |
| --- | --- |
| Suite final SQLite y sintaxis PHP | `composer check` correcto en PHP 8.5.11. Sintaxis de 179 archivos y 173 pruebas con 697 aserciones. |
| Dependencias | `composer validate --strict` válido. `composer audit --locked` sin avisos reportados por Packagist en la consulta. |
| Compilación y JavaScript | `npm run build:css` y `node --check` para administración, menú y entrenamiento correctos. |
| MySQL 8.0.46 limpio | Importación correcta. Etiquetó seis usuarios y cuatro rutinas de ejemplo. Los siete accesos iniciales quedaron deshabilitados. `core_upgrade` añadió 20 ejercicios y el reintento añadió cero. |
| MySQL 8.0.46 heredado | Se compararon 26 filas de usuarios, rutinas, asignaciones y registros sin cambios en los valores históricos. Quedaron dos FKs restrictivas de historial, tres índices operativos y tres responsables inferidos. Se comprobó que una identidad reutilizada, una rutina real y un plan ya versionado conservan su origen. El CLI rechazó un nombre de base diferente al conectado. |
| Semilla y tarea periódica en MySQL | La semilla agregó nueve planes en la primera ejecución y cero en la segunda. El tick omitió el ejemplo en alcance real. Con demostración habilitada registró una evaluación y un aumento de 30 a 30,75 kg. Otro tick dejó una aprobación, dos versiones y dos sesiones conservadas. |
| Chromium con HTTP y MySQL aislado | 42 visitas correctas. Verificó los tres roles, publicación del plan, captura, consulta de series, recuperación local y cierre de sesión. Escritorio 1280 × 900 y móvil 390 × 844 sin desbordamiento horizontal de página. Se comprobó el foco, el menú móvil y la navegación de respaldo sin JavaScript. |
| SMTP local sobre TLS | Cake entregó a un receptor de prueba con TLS implícito en 465 y STARTTLS en 587, autenticación y comprobación del código. Las conexiones con certificado no confiable se rechazaron. La entrega del proveedor queda pendiente. |

## 7. Matriz de cumplimiento

| Flujo | Actor o proceso | Evidencia |
| --- | --- | --- |
| Acceso, salida, recuperación y revocación | Tres roles | Pruebas HTTP de cuentas y administración, navegador y receptor SMTP local. |
| Catálogos, usuarios, arquetipos y asignación de responsable | ADMIN | CRUD HTTP, validaciones ORM, arquetipos de consulta y auditoría por atleta. |
| Crear, asignar, actualizar, retirar y consultar plan | ADMIN, TRAINER, ATHLETE según alcance | Pruebas HTTP de autoría, aislamiento, versionamiento, borrador y retiro. |
| Capturar series, corregir, anular y consultar historial | ATHLETE, TRAINER | Suite del Core y flujo HTTP de corrección tardía. Captura y detalle probados en Chromium. |
| Evaluar PER, fatiga, tonelaje, IEH y evidencias insuficientes | TRAINER, ADMIN, motor | Pruebas de cálculos y cobertura y auditoría del ranking. |
| Aprobar aumento, descarga y retorno | TRAINER, tarea periódica | Regresiones de redondeo, comparabilidad y retorno. Aumento real de prueba en MySQL. |
| Reejecutar migración, semilla y tarea | CLI | Evidencia en MySQL limpio y heredado. |
| Instalar con HTTPS, SMTP y tarea del proveedor | Operación | Procedimiento documentado. Activación y entrega externa pendientes. |

## 8. Dependencias externas y límites

- Para activar el sistema en Alwaysdata se necesita acceso al sitio, un dominio con HTTPS, la base de destino y un buzón SMTP. Se debe verificar recepción desde ese entorno y confirmar el primer resultado de la tarea programada. La latencia de la recuperación puede variar cuando existe un buzón asociado y se intenta el envío SMTP síncrono.
- El ensayo de migración usó bases sintéticas aisladas en MySQL 8.0.46. La base real necesita su propio respaldo y ensayo de restauración. Esta verificación no se ejecutó en MariaDB ni en PHP 8.1.
- El proceso periódico cubre la última semana cerrada. Si una interrupción abarcó varias semanas, el entrenador puede generar las anteriores desde la rutina.
- El trabajo quedó en el árbol local. Los commits y la publicación quedan sujetos a revisión y autorización.

## 9. Guion para la sustentación

1. Iniciar en **Resumen** con ADMIN. Alternar entre todos los datos y datos reales. Abrir **Seguimiento**, filtrar un atleta y mostrar el responsable y los registros históricos.
2. Entrar con TRAINER. Abrir **Demostración del core**, probar progresión, fatiga y retorno. Mostrar cómo se distingue una alerta de una propuesta y cómo IEH presenta el historial insuficiente.
3. Desde la ficha del atleta, publicar un plan de 3 × 10 y un peso identificable. Abrir **Evaluaciones** para mostrar cobertura y fatiga de otras rutinas.
4. Entrar con ATHLETE, registrar una sesión con series de trabajo y calentamiento. Consultar el detalle en **Historial**. Preparar una captura tardía y resolverla con TRAINER para mostrar las revisiones.
5. Mostrar una tarea `core_tick BASE_LOCAL --include-demo` sobre la base de sustentación y repetirla para verificar que no duplica ajustes. Consultar las versiones y el registro de la aprobación.
6. Mostrar recuperación por bandeja local con una cuenta sintética y cerrar sesión. [Preparación de la demostración](../README.md#datos-de-demostración)

## 10. Actividades para Jira

| Actividad | Aceptación |
| --- | --- |
| Endurecer cambios de credenciales y controles de ADMIN | Token revocado al editar la cuenta, versiones concurrentes y cierre de sesión validados. |
| Corregir evidencia de cierre y comparabilidad | Cobertura completa, semanas normales y revisiones preservadas en regresiones. |
| Validar retornos y ajustes | La carga de retorno coincide con el snapshot y el tick repetido conserva una aprobación. |
| Separar ejemplos y migrar datos históricos | Casos reales y sintéticos distinguibles, migración reiterable y FKs verificadas en MySQL. |
| Refinar Seguimiento y evaluación | Paginación con filtros, auditoría de plantillas y revisión de alertas sin pesos. |
| Validar navegación y demostración | Tres roles, captura y recuperación local comprobados en escritorio y móvil. |
| Preparar entrega y operación | README, arquitectura, modelo, resultados y guion actualizados. Activación del sitio, SMTP y cron como actividad de entorno. |
