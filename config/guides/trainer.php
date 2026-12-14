<?php
declare(strict_types=1);

return [
    'welcome' => [
        [
            'title' => 'Empieza en la bandeja',
            'text' => 'Revisa las decisiones de la semana. Desde Mis atletas puedes abrir una ficha y reunir sus planes, evaluaciones y sesiones.',
            'target' => '.trainer-inbox',
        ],
        [
            'title' => 'Publica un plan para tu atleta',
            'text' => 'En Rutinas, elige un atleta asignado y fija sus ejercicios, metas y cargas. También puedes adaptar una plantilla compatible.',
        ],
        [
            'title' => 'Decide con los registros de la semana',
            'text' => 'En Evaluaciones, compara cumplimiento y fatiga antes de ajustar el plan. Usa Demostración para practicar con casos ficticios.',
        ],
    ],
    'tour' => [
        'inbox' => 'Revisa decisiones pendientes, solicitudes de corrección y fichas de tus atletas asignados.',
        'routines' => 'Publica planes, consulta sus versiones y ajusta los límites de aumento de carga.',
        'exercises' => 'Busca un movimiento y consulta la carga y el volumen por sesión de un atleta asignado.',
        'evaluations' => 'Elige una semana cerrada, abre sus sesiones y decide sobre las propuestas de carga.',
        'corrections' => 'Compara el registro anterior con el solicitado antes de resolver un cambio.',
        'demo' => 'Practica decisiones de carga y corrección con casos ficticios que puedes reiniciar.',
        'account' => 'Ajusta tu nombre de usuario y foto de perfil. Cambia la contraseña con un código enviado a tu correo.',
    ],
    'pages' => [
        'Trainer.index' => [
            'title' => 'Bandeja',
            'steps' => [
                [
                    'title' => 'Comprueba el estado de la semana',
                    'text' => 'Abre los recuentos de correcciones pendientes o rutinas evaluadas para ir al listado correspondiente.',
                    'target' => '.trainer-inbox',
                ],
                [
                    'title' => 'Abre una decisión pendiente',
                    'text' => 'Pulsa Revisar para abrir el retorno, la alerta o la propuesta. Si faltan evaluaciones, búscalas en Evaluaciones.',
                    'target' => '.workspace-section',
                ],
                [
                    'title' => 'Entra en la ficha del atleta',
                    'text' => 'En Mis atletas, pulsa Ver ficha para consultar sus planes y sesiones. Los borradores guardados también se pueden retomar desde la bandeja.',
                    'target' => '.roster',
                ],
            ],
        ],
        'Trainer.athlete' => [
            'title' => 'Ficha del atleta',
            'steps' => [
                [
                    'title' => 'Crea una rutina o continúa un borrador',
                    'text' => 'Comprueba el arquetipo y abre Crear rutina o Continuar borrador si está disponible. Administración puede completar el arquetipo si falta.',
                    'target' => '.workspace-heading',
                ],
                [
                    'title' => 'Abre un plan o una evaluación',
                    'text' => 'En Rutinas, distingue En curso de Historial. En Evaluaciones puedes abrir los resultados ya guardados.',
                    'target' => '.routine-shelf',
                ],
                [
                    'title' => 'Acota el historial por fechas',
                    'text' => 'Usa Desde y Hasta para encontrar una sesión y consultar sus series y revisiones.',
                    'target' => 'form.workspace-inline',
                ],
            ],
        ],
        'Trainer.routines' => [
            'title' => 'Rutinas',
            'steps' => [
                [
                    'title' => 'Busca el plan que quieres revisar',
                    'text' => 'Escribe el nombre de una rutina o atleta, o filtra por estado o arquetipo. Pulsa Filtrar rutinas.',
                    'target' => 'form.workspace-inline',
                ],
                [
                    'title' => 'Abre la rutina desde En curso o Historial',
                    'text' => 'Despliega la sección que corresponda. Cada tarjeta muestra el estado y enlaza a la ficha del plan.',
                    'target' => '.routine-shelf',
                ],
                [
                    'title' => 'Inicia un plan',
                    'text' => 'Pulsa Crear rutina y elige a uno de tus atletas asignados.',
                    'target' => '.workspace-heading',
                ],
            ],
        ],
        'Trainer.selectRoutineAthlete' => [
            'title' => 'Elegir atleta',
            'steps' => [
                [
                    'title' => 'Selecciona a quien va dirigido el plan',
                    'text' => 'Elige un atleta de tu lista. Si no hay ninguno disponible, Administración puede revisar la asignación y el arquetipo.',
                    'target' => 'select[name="athlete"]',
                ],
                [
                    'title' => 'Continúa al editor',
                    'text' => 'Pulsa Continuar. En el editor podrás planificar desde cero o buscar una plantilla para ese atleta.',
                    'target' => 'form.workspace-inline',
                ],
            ],
        ],
        'Trainer.addRoutine' => [
            'title' => 'Nueva rutina',
            'steps' => [
                [
                    'title' => 'Define el propósito del plan',
                    'text' => 'Pon un nombre y elige el objetivo. Abre Consultar plantillas de referencia si quieres reutilizar una estructura del mismo arquetipo y objetivo.',
                    'target' => '.program-editor__meta',
                ],
                [
                    'title' => 'Prescribe el entrenamiento',
                    'text' => 'Añade ejercicios con series, repeticiones y peso. Si organizas el plan por días, asigna un día a cada ejercicio. Con una plantilla, confirma los pesos del atleta.',
                    'target' => '[data-plan-items]',
                ],
                [
                    'title' => 'Fija los permisos de aumento',
                    'text' => 'Deja el límite vacío o en cero si prefieres decidir cada aumento. Un límite positivo permite ajustes que cumplan la cobertura, el objetivo y el umbral de fatiga.',
                    'target' => '.program-editor__automation',
                ],
                [
                    'title' => 'Publica el plan o retómalo más tarde',
                    'text' => 'Si usas una plantilla y faltan pesos, puedes Guardar borrador. Publicar plan crea la primera versión. Si diseñaste la estructura, puedes darle un nombre público para compartirla.',
                    'target' => '.program-editor__actions',
                ],
            ],
        ],
        'Trainer.editRoutine' => [
            'title' => 'Editar rutina',
            'steps' => [
                [
                    'title' => 'Revisa qué vas a cambiar',
                    'text' => 'Comprueba el atleta y ajusta los ejercicios, su calendario o las metas de carga, series y repeticiones.',
                    'target' => '[data-plan-items]',
                ],
                [
                    'title' => 'Revisa el límite automático',
                    'text' => 'Confirma el porcentaje máximo o déjalo en cero para revisar los aumentos manualmente.',
                    'target' => '.program-editor__automation',
                ],
                [
                    'title' => 'Registra el motivo y guarda',
                    'text' => 'Describe el cambio antes de guardar. El plan conserva las versiones anteriores que sirven de referencia al historial de sesiones.',
                    'target' => '.program-editor__actions',
                ],
            ],
        ],
        'Trainer.routine' => [
            'title' => 'Detalle de rutina',
            'steps' => [
                [
                    'title' => 'Lee la prescripción vigente',
                    'text' => 'Consulta los días, ejercicios y metas de la rutina. Si el plan admite cambios, usa Editar plan para guardar una nueva versión.',
                    'target' => '.routine-detail',
                ],
                [
                    'title' => 'Contrasta el plan con el historial',
                    'text' => 'Abre las sesiones del periodo y revisa Versiones anteriores del plan cuando estén disponibles.',
                ],
                [
                    'title' => 'Evalúa la semana o revisa la descarga',
                    'text' => 'Para evaluar, elige el lunes de una semana terminada. Si la descarga venció, puedes restaurar los pesos previos desde el bloque de retorno.',
                ],
                [
                    'title' => 'Registra el cierre o el retiro',
                    'text' => 'Elige el resultado al cerrar la ejecución. Si necesitas retirar la rutina del listado activo, escribe el motivo. El historial queda disponible.',
                    'target' => '.workspace-section:has(#retire-reason)',
                ],
            ],
        ],
        'Trainer.exercises' => [
            'title' => 'Ejercicios',
            'steps' => [
                [
                    'title' => 'Filtra el catálogo',
                    'text' => 'Busca por nombre y acota por grupo muscular o equipo. Usa Limpiar para volver a ver el catálogo completo.',
                    'target' => '.exercise-filters',
                ],
                [
                    'title' => 'Abre la ficha de un movimiento',
                    'text' => 'Selecciona un ejercicio para consultar los músculos que intervienen y revisar su historial de entrenamiento.',
                    'target' => '.exercise-library',
                ],
            ],
        ],
        'Trainer.exercise' => [
            'title' => 'Ficha del ejercicio',
            'steps' => [
                [
                    'title' => 'Consulta el movimiento',
                    'text' => 'Revisa el equipo y los músculos implicados antes de comparar el desempeño del atleta.',
                    'target' => '.exercise-detail',
                ],
                [
                    'title' => 'Elige atleta y periodo',
                    'text' => 'Selecciona un atleta asignado y pulsa Ver periodo. Los gráficos muestran carga máxima y volumen de las series de trabajo.',
                    'target' => 'form.workspace-inline',
                ],
                [
                    'title' => 'Abre una sesión para ver sus series',
                    'text' => 'Despliega la fecha para ver peso, repeticiones y esfuerzo percibido. Los registros anteriores aparecen como resúmenes separados.',
                    'target' => '.exercise-session',
                ],
            ],
        ],
        'Trainer.session' => [
            'title' => 'Detalle de sesión',
            'steps' => [
                [
                    'title' => 'Confirma qué sesión estás revisando',
                    'text' => 'Comprueba la rutina, la fecha y la hora. Busca la versión marcada como Vigente y comprueba si el registro fue anulado.',
                    'target' => '.workspace-heading',
                ],
                [
                    'title' => 'Compara las series entre versiones',
                    'text' => 'Revisa el peso, las repeticiones, el calentamiento y el esfuerzo. Cuando hubo cambios, la versión anterior y su motivo quedan en el historial.',
                    'target' => '.workspace-section',
                ],
            ],
        ],
        'Trainer.evaluations' => [
            'title' => 'Evaluaciones',
            'steps' => [
                [
                    'title' => 'Elige un atleta',
                    'text' => 'Identifica su rutina activa y pulsa Detalles para revisar el rendimiento semanal. Si aún no tiene plan, puedes publicarlo desde Rutinas.',
                    'target' => '.weekly-roster',
                ],
                [
                    'title' => 'Vuelve a una evaluación guardada',
                    'text' => 'Despliega Evaluaciones guardadas para abrir una semana ya registrada y revisar sus resultados.',
                    'target' => '.weekly-roster__history',
                ],
            ],
        ],
        'Trainer.weeklyReview' => [
            'title' => 'Revisión semanal',
            'steps' => [
                [
                    'title' => 'Selecciona la rutina y la semana',
                    'text' => 'Elige la rutina y el lunes de una semana terminada. Usa Anterior o Siguiente para cambiar de semana.',
                    'target' => '.weekly-review__filters',
                ],
                [
                    'title' => 'Interpreta el cumplimiento y la fatiga',
                    'text' => 'Comprueba cuántos ejercicios tienen registros comparables. El cumplimiento corresponde a esta rutina y la fatiga total incluye las otras rutinas del atleta.',
                    'target' => '.weekly-review__verdict',
                ],
                [
                    'title' => 'Abre un día y comprueba las series',
                    'text' => 'Despliega una fecha para ver cuánto volumen registró el atleta, con qué rutina y qué series explican el resultado.',
                    'target' => '.weekly-day',
                ],
                [
                    'title' => 'Guarda o abre la evaluación',
                    'text' => 'Cuando la acción esté disponible, guarda la evaluación para revisar las propuestas. Si ya existe, abre la evaluación guardada.',
                    'target' => '.weekly-review__summary',
                ],
            ],
        ],
        'Trainer.evaluation' => [
            'title' => 'Evaluación guardada',
            'steps' => [
                [
                    'title' => 'Comprueba el resultado antes de decidir',
                    'text' => 'Revisa el cumplimiento del entrenamiento (PER), el volumen, la fatiga y el dictamen por ejercicio. Si hay pocos registros comparables, revisa la cobertura antes de actuar.',
                    'target' => '.weekly-load, .evaluation-summary, [aria-label="Resultados por ejercicio"]',
                ],
                [
                    'title' => 'Revisa los pesos propuestos',
                    'text' => 'Si la propuesta sigue vigente, compara los pesos base y propuestos. Aprueba con un motivo para publicar una versión nueva. Al aprobar una descarga, puedes autorizar el retorno automático.',
                    'target' => '[aria-label="Ajustes de carga"]',
                ],
                [
                    'title' => 'Deja constancia de tu revisión',
                    'text' => 'Cuando aparezca el seguimiento, escribe tu decisión u observación y marca la evaluación como revisada.',
                    'target' => '[name="reviewNote"]',
                ],
                [
                    'title' => 'Evaluación semanal',
                    'text' => 'Comprueba el nombre del atleta, el lunes de inicio de la semana y la versión de la evaluación.',
                    'target' => '.workspace-heading',
                ],
            ],
        ],
        'Trainer.corrections' => [
            'title' => 'Correcciones',
            'steps' => [
                [
                    'title' => 'Identifica la solicitud que falta resolver',
                    'text' => 'Busca al atleta y la fecha de entrenamiento. El estado indica si la solicitud sigue pendiente o si ya se resolvió.',
                    'target' => '.workspace-list',
                ],
                [
                    'title' => 'Abre el registro para compararlo',
                    'text' => 'En Ver solicitud puedes leer el motivo del atleta y examinar el cambio antes de decidir.',
                    'target' => '.workspace-list .workspace-link',
                ],
            ],
        ],
        'Trainer.correction' => [
            'title' => 'Solicitud de corrección',
            'steps' => [
                [
                    'title' => 'Comprueba el motivo y las dos versiones',
                    'text' => 'Identifica si es una edición, una anulación o un registro tardío. Compara las series anteriores con las solicitadas cuando estén disponibles.',
                    'target' => '.workspace-section--split',
                ],
                [
                    'title' => 'Resuelve el cambio pendiente',
                    'text' => 'Si la solicitud sigue pendiente, aprueba o rechaza. Una aprobación conserva el historial y puede recalcular las evaluaciones que usaron el registro.',
                    'target' => 'form.workspace-inline',
                ],
            ],
        ],
        'Trainer.demo' => [
            'title' => 'Demostración',
            'steps' => [
                [
                    'title' => 'Selecciona un caso ficticio',
                    'text' => 'Prueba cómo responde el sistema ante un aumento, una descarga, una corrección u otro escenario.',
                    'target' => '.demo-workspace__scenarios',
                ],
                [
                    'title' => 'Compara los resultados del caso',
                    'text' => 'Lee el dictamen y, cuando aparezcan, compara los pesos propuestos, las versiones de plan o el historial de plantillas.',
                    'target' => '.demo-workspace__case',
                ],
                [
                    'title' => 'Practica y reinicia el caso',
                    'text' => 'Si aparece una acción, pruébala y luego pulsa Reiniciar caso. Los cambios de práctica solo se guardan en tu sesión de demostración.',
                    'target' => '.demo-workspace__case form',
                ],
            ],
        ],
    ],
];
