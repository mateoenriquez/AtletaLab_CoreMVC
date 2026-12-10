<?php
declare(strict_types=1);

return [
    'plans' => [
        'ppl' => [
            1 => ['Empuje', [['PRESS_BANCA', 3, 8, 42.5], ['PRESS_INCL_MANC', 2, 10, 14], ['PRESS_HOMBRO_MANC', 2, 10, 10], ['ELEV_LATERAL', 2, 12, 5], ['EXT_TRICEPS', 2, 12, 12]]],
            3 => ['Tracción', [['JALON_PECHO', 3, 8, 36], ['REMO_POLEA', 2, 10, 32], ['REMO_MANC', 2, 10, 14], ['FACE_PULL', 2, 12, 10], ['CURL_MARTILLO', 2, 12, 8]]],
            5 => ['Piernas', [['SENTADILLA', 3, 8, 48], ['PESO_RUMANO', 2, 10, 40], ['EXT_PIERNA', 2, 12, 18], ['CURL_FEMORAL', 2, 12, 15], ['GEMELOS', 2, 12, 22]]],
        ],
        'full' => [
            1 => ['Cuerpo completo A', [['SENTADILLA_GOBLET', 2, 10, 16], ['PRESS_BANCA', 2, 8, 27.5], ['REMO_POLEA', 2, 10, 22], ['CURL_FEMORAL', 1, 12, 12], ['PALLOF_PRESS', 1, 12, 8]]],
            3 => ['Cuerpo completo B', [['PESO_RUMANO', 2, 8, 30], ['PRESS_HOMBRO_MANC', 2, 10, 9], ['JALON_PECHO', 2, 10, 25], ['ZANCADAS', 1, 10, 7], ['CRUNCH_POLEA', 2, 12, 10]]],
            5 => ['Cuerpo completo C', [['PRENSA_PIERNA', 2, 10, 36], ['PRESS_BANCA', 2, 10, 27.5], ['REMO_MANC', 2, 10, 10], ['HIP_THRUST', 1, 12, 24], ['GEMELOS', 1, 12, 16]]],
        ],
        'arnold' => [
            1 => ['Pecho y espalda', [['PRESS_BANCA', 3, 8, 42.5], ['JALON_PECHO', 3, 8, 34], ['PRESS_INCL_MANC', 2, 10, 13], ['REMO_POLEA', 2, 10, 30], ['APERTURAS', 2, 12, 6], ['FACE_PULL', 1, 12, 9]]],
            3 => ['Piernas y abdomen', [['PRENSA_PIERNA', 3, 8, 55], ['PESO_RUMANO', 2, 10, 35], ['EXT_PIERNA', 2, 12, 20], ['CURL_FEMORAL', 2, 12, 15], ['GEMELOS', 2, 12, 20], ['CRUNCH_POLEA', 1, 12, 12]]],
            5 => ['Hombros y brazos', [['PRESS_HOMBRO_MANC', 2, 8, 12], ['ELEV_LATERAL', 2, 12, 6], ['CURL_BICEPS', 2, 10, 13], ['EXT_TRICEPS', 2, 10, 15], ['CURL_MARTILLO', 1, 12, 7]]],
        ],
        'functional' => [
            1 => ['Fuerza funcional A', [['SENTADILLA_GOBLET', 2, 15, 8], ['FLEXIONES', 2, 15, 0], ['REMO_MANC', 2, 15, 6], ['HIP_THRUST', 1, 15, 10], ['PALLOF_PRESS', 1, 18, 5]]],
            4 => ['Fuerza funcional B', [['ZANCADAS', 2, 15, 4], ['PRESS_MANC', 2, 15, 5], ['REMO_POLEA', 2, 15, 12], ['GEMELOS', 1, 18, 10], ['CRUNCH_POLEA', 1, 18, 6]]],
        ],
        'upperLower' => [
            1 => ['Torso A', [['PRESS_BANCA', 2, 8, 35], ['REMO_POLEA', 2, 10, 28], ['JALON_PECHO', 2, 10, 30], ['ELEV_LATERAL', 1, 12, 6], ['EXT_TRICEPS', 1, 12, 10]]],
            2 => ['Piernas A', [['SENTADILLA', 2, 8, 40], ['PESO_RUMANO', 2, 10, 32], ['EXT_PIERNA', 1, 12, 14], ['CURL_FEMORAL', 1, 12, 14], ['GEMELOS', 1, 12, 18]]],
            4 => ['Torso B', [['PRESS_INCL_MANC', 2, 10, 12], ['REMO_MANC', 2, 10, 12], ['PRESS_HOMBRO_MANC', 2, 10, 8], ['FACE_PULL', 1, 12, 8], ['CURL_MARTILLO', 1, 12, 7]]],
            5 => ['Piernas B', [['PRENSA_PIERNA', 2, 10, 48], ['HIP_THRUST', 2, 10, 28], ['ZANCADAS', 1, 10, 6], ['CURL_FEMORAL', 1, 12, 14], ['GEMELOS', 1, 12, 18]]],
        ],
    ],
    'athletes' => [
        ['MATEO', 'mateo@atletalab.test', 'Push Pull Legs · Mateo', 'ppl', 'HIPERTROFIA', 1, 'steady', true],
        ['LUCIA', 'lucia@atletalab.test', 'Fullbody · Lucía', 'full', 'HIPERTROFIA', 0.9, 'steady', true],
        ['CAMILA', 'camila@atletalab.test', 'Arnold Split adaptado · Camila', 'arnold', 'HIPERTROFIA', 1.2, 'steady', true],
        ['DANIEL', 'daniel@atletalab.test', 'Funcional · Daniel', 'functional', 'RESISTENCIA', 1, 'stalled', true],
        ['ALBA', 'demo.atleta1@atletalab.test', 'Fullbody · Alba', 'full', 'HIPERTROFIA', 0.8, 'steady', false],
        ['BRUNO', 'demo.atleta2@atletalab.test', 'Torso/Pierna · Bruno', 'upperLower', 'HIPERTROFIA', 0.9, 'deload', false],
        ['CLARA', 'demo.atleta3@atletalab.test', 'Arnold Split adaptado · Clara', 'arnold', 'HIPERTROFIA', 0.8, 'steady', false],
        ['DAVID', 'demo.atleta4@atletalab.test', 'Push Pull Legs · David', 'ppl', 'HIPERTROFIA', 0.85, 'under', false],
        ['ELENA', 'demo.atleta5@atletalab.test', 'Torso/Pierna · Elena', 'upperLower', 'HIPERTROFIA', 0.8, 'fatigue', false],
    ],
];
