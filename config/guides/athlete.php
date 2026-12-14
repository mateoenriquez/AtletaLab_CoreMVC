<?php
declare(strict_types=1);

$editor = [
    [
        'title' => 'Define tu objetivo',
        'text' => 'Escribe un nombre para reconocer tu rutina y elige el objetivo de entrenamiento.',
        'target' => '.program-editor__meta',
    ],
    [
        'title' => 'Prescribe cada ejercicio',
        'text' => 'Elige el ejercicio e indica series, repeticiones y peso. Si usas un calendario semanal, asigna un día a cada movimiento.',
        'target' => '[data-plan-row]',
    ],
    [
        'title' => 'Publica tu rutina',
        'text' => 'Agrega los movimientos necesarios y publica. Si estás editando, escribe el motivo y guarda la nueva versión.',
        'target' => '.program-editor__actions',
    ],
];

return [
    'welcome' => [
        ['title' => 'Tu entrenamiento en AtletaLab', 'text' => 'En Entrenar encontrarás tus rutinas activas y el acceso al registro de hoy.'],
        ['title' => 'Registra lo que hiciste', 'text' => 'Anota el peso y las repeticiones de cada serie y el esfuerzo percibido de cada ejercicio.'],
        ['title' => 'Sigue tu progreso', 'text' => 'Consulta tus sesiones en Historial o sigue la carga y el volumen de un movimiento en Ejercicios.'],
    ],
    'tour' => [
        'training' => 'Consulta qué toca hoy y empieza el registro de una sesión cuando tengas ejercicios programados.',
        'routines' => 'Revisa el calendario de tus planes, abre rutinas anteriores y administra las rutinas personales que creaste.',
        'exercises' => 'Busca un ejercicio y consulta su ficha, tus series y tus gráficos por periodo.',
        'history' => 'Filtra tus sesiones, consulta resultados semanales y sigue el estado de tus correcciones.',
        'account' => 'Edita tu nombre de usuario, tu foto de perfil y tu contraseña.',
    ],
    'pages' => [
        'Athlete.index' => [
            'title' => 'Entrenar',
            'steps' => [
                ['title' => 'Identifica qué toca hoy', 'text' => 'Cada tarjeta muestra el objetivo de la rutina. En un día de descanso puedes abrir el plan para consultar su calendario.', 'target' => '.workout-home__entry'],
                ['title' => 'Abre el registro', 'text' => 'Usa Registrar sesión cuando haya ejercicios para hoy. Si aún no tienes un plan, puedes revisar Rutinas o crear una rutina personal si tu perfil tiene arquetipo.', 'target' => '.workout-home__actions, .workspace-note'],
            ],
        ],
        'Athlete.routines' => [
            'title' => 'Rutinas',
            'steps' => [
                ['title' => 'Elige una rutina', 'text' => 'Abre una rutina para consultar su calendario, sus cargas y sus sesiones. Las rutinas anteriores conservan su historial.', 'target' => '.workspace-list, .routine-cards'],
                ['title' => 'Crea una rutina personal', 'text' => 'En Crear rutina puedes definir tu propio plan. El editor está disponible para las rutinas personales que tú publicaste.', 'target' => '.workspace-heading a'],
            ],
        ],
        'Athlete.routine' => [
            'title' => 'Detalle de rutina',
            'steps' => [
                ['title' => 'Consulta el plan', 'text' => 'Revisa los días, ejercicios, series, repeticiones y cargas. Expande los días para ver los movimientos previstos.', 'target' => '.routine-detail'],
                ['title' => 'Registra en la fecha correcta', 'text' => 'Usa el registro de hoy cuando toque entrenar. Para recuperar una sesión, abre el selector e indica la fecha real.', 'target' => '.heading-actions'],
                ['title' => 'Abre una sesión anterior', 'text' => 'Si ya hay registros, abre una sesión realizada para consultar sus series y revisiones.', 'target' => '.workspace-section .workspace-list'],
            ],
        ],
        'Athlete.addRoutine' => ['title' => 'Crear rutina personal', 'steps' => $editor],
        'Athlete.editRoutine' => ['title' => 'Editar rutina personal', 'steps' => $editor],
        'Athlete.capture' => [
            'title' => 'Registrar sesión',
            'steps' => [
                ['title' => 'Confirma la fecha', 'text' => 'Comprueba cuándo entrenaste. Cambia la fecha si registras una sesión anterior para cargar los ejercicios previstos para ese día.', 'target' => '.workout-date summary'],
                ['title' => 'Marca y registra cada ejercicio', 'text' => 'Selecciona los ejercicios que hiciste. Anota peso y repeticiones por serie, marca el calentamiento y registra un RPE por ejercicio.', 'target' => '[data-record-exercise]'],
                ['title' => 'Guarda o envía la solicitud', 'text' => 'La sesión de una semana abierta se guarda directamente. Si la semana cerró, escribe el motivo y envía la solicitud para revisión.', 'target' => '.session-form__actions'],
            ],
        ],
        'Athlete.exercises' => [
            'title' => 'Biblioteca de ejercicios',
            'steps' => [
                ['title' => 'Encuentra un ejercicio', 'text' => 'Busca por nombre o filtra por grupo muscular y equipo. Puedes combinar los tres filtros.', 'target' => '.exercise-filters'],
                ['title' => 'Abre su ficha', 'text' => 'Selecciona un movimiento en los resultados para consultar sus características y tus registros.', 'target' => '.exercise-library__item'],
            ],
        ],
        'Athlete.exercise' => [
            'title' => 'Ficha y progreso del ejercicio',
            'steps' => [
                ['title' => 'Consulta el movimiento', 'text' => 'La ficha muestra los músculos principales y el equipo cuando está disponible.', 'target' => '.exercise-detail__information'],
                ['title' => 'Elige un periodo', 'text' => 'Usa Ver periodo para comparar la carga máxima y el volumen de tus series de trabajo. Los gráficos aparecen cuando hay datos.', 'target' => 'select[name="period"]'],
                ['title' => 'Revisa las series', 'text' => 'Expande una fecha para ver las series y distinguir el calentamiento. Abrir sesión lleva a su historial completo.', 'target' => '.exercise-session summary'],
            ],
        ],
        'Athlete.history' => [
            'title' => 'Historial de entrenamiento',
            'steps' => [
                ['title' => 'Filtra las sesiones', 'text' => 'Elige un intervalo de fechas para localizar tus sesiones y ver el tonelaje y la fatiga de ese periodo.', 'target' => 'form.workspace-inline'],
                ['title' => 'Abre el detalle', 'text' => 'Usa Ver sesión para consultar las series vigentes y sus revisiones. Las solicitudes de corrección muestran su estado en Historial.', 'target' => '.workspace-list__row a'],
                ['title' => 'Consulta tus resultados semanales', 'text' => 'Los resultados muestran el cumplimiento calculado y señalan si faltan ejercicios comparables.', 'target' => '.workspace-section h2'],
            ],
        ],
        'Athlete.session' => [
            'title' => 'Detalle de sesión',
            'steps' => [
                ['title' => 'Lee la versión vigente', 'text' => 'Revisa la fecha, el RPE y las series registradas. Las versiones anteriores quedan debajo de la vigente.', 'target' => '.workspace-section h2'],
                ['title' => 'Corrige si hace falta', 'text' => 'Si el registro sigue vigente, usa Corregir registro para cambiar sus series o anularlo con un motivo.', 'target' => '.workspace-heading a'],
            ],
        ],
        'Athlete.correct' => [
            'title' => 'Corregir o anular una sesión',
            'steps' => [
                ['title' => 'Revisa los datos actuales', 'text' => 'Ajusta las series y el esfuerzo de los ejercicios que registraste.', 'target' => '[data-record-exercise]'],
                ['title' => 'Explica el cambio', 'text' => 'Escribe el motivo y elige corregir o anular. Cuando la semana ya cerró, revisa el estado de la solicitud en Historial.', 'target' => '.session-form__actions'],
            ],
        ],
    ],
];
