<?php
declare(strict_types=1);

return [
    'PRESS_BANCA' => [
        'source' => 'Barbell_Bench_Press_-_Medium_Grip', 'equipment' => 'Barra', 'primary' => 'Pectorales', 'secondary' => 'Tríceps · Hombros',
    ],
    'APERTURAS' => [
        'source' => 'Dumbbell_Flyes', 'equipment' => 'Mancuernas', 'primary' => 'Pectorales', 'secondary' => 'Hombros',
    ],
    'REMO_BARRA' => [
        'source' => 'Bent_Over_Barbell_Row', 'equipment' => 'Barra', 'primary' => 'Espalda superior', 'secondary' => 'Dorsales · Bíceps',
    ],
    'JALON_PECHO' => [
        'source' => 'Wide-Grip_Lat_Pulldown', 'equipment' => 'Polea', 'primary' => 'Dorsales', 'secondary' => 'Bíceps · Espalda superior',
    ],
    'SENTADILLA' => [
        'source' => 'Barbell_Squat', 'equipment' => 'Barra', 'primary' => 'Cuádriceps', 'secondary' => 'Glúteos · Core',
    ],
    'PESO_RUMANO' => [
        'source' => 'Romanian_Deadlift', 'equipment' => 'Barra', 'primary' => 'Isquiotibiales', 'secondary' => 'Glúteos · Espalda baja',
    ],
    'PRESS_MILITAR' => [
        'source' => 'Standing_Military_Press', 'equipment' => 'Barra', 'primary' => 'Hombros', 'secondary' => 'Tríceps',
    ],
    'ELEV_LATERAL' => [
        'source' => 'Side_Lateral_Raise', 'equipment' => 'Mancuernas', 'primary' => 'Hombros', 'secondary' => 'Trapecio',
    ],
    'CURL_BICEPS' => [
        'source' => 'Barbell_Curl', 'equipment' => 'Barra', 'primary' => 'Bíceps', 'secondary' => 'Antebrazos',
    ],
    'EXT_TRICEPS' => [
        'source' => 'Triceps_Pushdown_-_Rope_Attachment', 'equipment' => 'Polea', 'primary' => 'Tríceps', 'secondary' => '',
    ],
    'CRUNCH_POLEA' => [
        'source' => 'Cable_Crunch', 'equipment' => 'Polea', 'primary' => 'Abdominales', 'secondary' => '',
    ],
    'PALLOF_PRESS' => [
        'source' => 'Pallof_Press', 'equipment' => 'Polea', 'primary' => 'Abdominales', 'secondary' => 'Oblicuos',
    ],
    'PRESS_MANC' => [
        'source' => 'Dumbbell_Bench_Press', 'equipment' => 'Mancuernas', 'primary' => 'Pectorales', 'secondary' => 'Tríceps · Hombros',
        'seed' => ['name' => 'Press de banca con mancuernas', 'muscleGroup' => 'Pecho', 'fatigueCoefficient' => '1.35', 'description' => 'Empuje horizontal en banco plano con dos mancuernas.'],
    ],
    'PRESS_INCL_MANC' => [
        'source' => 'Incline_Dumbbell_Press', 'equipment' => 'Mancuernas', 'primary' => 'Pectorales', 'secondary' => 'Tríceps · Hombros',
        'seed' => ['name' => 'Press inclinado con mancuernas', 'muscleGroup' => 'Pecho', 'fatigueCoefficient' => '1.35', 'description' => 'Empuje de pecho sobre un banco inclinado.'],
    ],
    'FLEXIONES' => [
        'source' => 'Pushups', 'equipment' => 'Peso corporal', 'primary' => 'Pectorales', 'secondary' => 'Tríceps · Core',
        'seed' => ['name' => 'Flexiones', 'muscleGroup' => 'Pecho', 'fatigueCoefficient' => '0.90', 'description' => 'Empuje horizontal con apoyo de manos y pies.'],
    ],
    'DOMINADAS' => [
        'source' => 'Pullups', 'equipment' => 'Peso corporal', 'primary' => 'Dorsales', 'secondary' => 'Bíceps · Espalda superior',
        'seed' => ['name' => 'Dominadas', 'muscleGroup' => 'Espalda', 'fatigueCoefficient' => '1.70', 'description' => 'Tracción vertical desde una barra fija.'],
    ],
    'REMO_MANC' => [
        'source' => 'One-Arm_Dumbbell_Row', 'equipment' => 'Mancuernas', 'primary' => 'Espalda superior', 'secondary' => 'Dorsales · Bíceps',
        'seed' => ['name' => 'Remo con mancuerna', 'muscleGroup' => 'Espalda', 'fatigueCoefficient' => '1.10', 'description' => 'Tracción horizontal unilateral.'],
    ],
    'REMO_POLEA' => [
        'source' => 'Seated_Cable_Rows', 'equipment' => 'Polea', 'primary' => 'Espalda superior', 'secondary' => 'Dorsales · Bíceps',
        'seed' => ['name' => 'Remo sentado en polea', 'muscleGroup' => 'Espalda', 'fatigueCoefficient' => '1.15', 'description' => 'Tracción horizontal sentado con cable.'],
    ],
    'PESO_MUERTO' => [
        'source' => 'Barbell_Deadlift', 'equipment' => 'Barra', 'primary' => 'Isquiotibiales', 'secondary' => 'Glúteos · Espalda baja',
        'seed' => ['name' => 'Peso muerto convencional', 'muscleGroup' => 'Pierna', 'fatigueCoefficient' => '2.20', 'description' => 'Levantamiento desde el suelo mediante extensión de cadera y rodilla.'],
    ],
    'PRENSA_PIERNA' => [
        'source' => 'Leg_Press', 'equipment' => 'Máquina', 'primary' => 'Cuádriceps', 'secondary' => 'Glúteos',
        'seed' => ['name' => 'Prensa de piernas', 'muscleGroup' => 'Pierna', 'fatigueCoefficient' => '1.60', 'description' => 'Empuje de piernas desde el asiento de la máquina.'],
    ],
    'EXT_PIERNA' => [
        'source' => 'Leg_Extensions', 'equipment' => 'Máquina', 'primary' => 'Cuádriceps', 'secondary' => '',
        'seed' => ['name' => 'Extensión de piernas', 'muscleGroup' => 'Pierna', 'fatigueCoefficient' => '0.70', 'description' => 'Extensión de rodilla en máquina.'],
    ],
    'CURL_FEMORAL' => [
        'source' => 'Lying_Leg_Curls', 'equipment' => 'Máquina', 'primary' => 'Isquiotibiales', 'secondary' => '',
        'seed' => ['name' => 'Curl femoral tumbado', 'muscleGroup' => 'Pierna', 'fatigueCoefficient' => '0.85', 'description' => 'Flexión de rodilla en máquina con el torso apoyado.'],
    ],
    'HIP_THRUST' => [
        'source' => 'Barbell_Hip_Thrust', 'equipment' => 'Barra', 'primary' => 'Glúteos', 'secondary' => 'Isquiotibiales',
        'seed' => ['name' => 'Empuje de cadera con barra', 'muscleGroup' => 'Pierna', 'fatigueCoefficient' => '1.40', 'description' => 'Extensión de cadera con la espalda alta apoyada.'],
    ],
    'SENTADILLA_GOBLET' => [
        'source' => 'Goblet_Squat', 'equipment' => 'Kettlebell', 'primary' => 'Cuádriceps', 'secondary' => 'Glúteos · Core',
        'seed' => ['name' => 'Sentadilla goblet', 'muscleGroup' => 'Pierna', 'fatigueCoefficient' => '1.20', 'description' => 'Sentadilla con la carga sostenida delante del pecho.'],
    ],
    'ZANCADAS' => [
        'source' => 'Dumbbell_Lunges', 'equipment' => 'Mancuernas', 'primary' => 'Cuádriceps', 'secondary' => 'Glúteos',
        'seed' => ['name' => 'Zancadas con mancuernas', 'muscleGroup' => 'Pierna', 'fatigueCoefficient' => '1.35', 'description' => 'Trabajo unilateral mediante un paso largo.'],
    ],
    'GEMELOS' => [
        'source' => 'Standing_Calf_Raises', 'equipment' => 'Máquina', 'primary' => 'Pantorrillas', 'secondary' => '',
        'seed' => ['name' => 'Elevación de pantorrillas', 'muscleGroup' => 'Pierna', 'fatigueCoefficient' => '0.65', 'description' => 'Elevación de talones de pie en máquina.'],
    ],
    'PRESS_HOMBRO_MANC' => [
        'source' => 'Dumbbell_Shoulder_Press', 'equipment' => 'Mancuernas', 'primary' => 'Hombros', 'secondary' => 'Tríceps',
        'seed' => ['name' => 'Press de hombros con mancuernas', 'muscleGroup' => 'Hombro', 'fatigueCoefficient' => '1.25', 'description' => 'Empuje vertical con mancuernas.'],
    ],
    'FACE_PULL' => [
        'source' => 'Face_Pull', 'equipment' => 'Polea', 'primary' => 'Hombros', 'secondary' => 'Espalda superior',
        'seed' => ['name' => 'Face pull', 'muscleGroup' => 'Hombro', 'fatigueCoefficient' => '0.70', 'description' => 'Tracción de cuerda hacia la altura de la cara.'],
    ],
    'CURL_MARTILLO' => [
        'source' => 'Hammer_Curls', 'equipment' => 'Mancuernas', 'primary' => 'Bíceps', 'secondary' => 'Antebrazos',
        'seed' => ['name' => 'Curl martillo', 'muscleGroup' => 'Brazo', 'fatigueCoefficient' => '0.65', 'description' => 'Flexión de codo con agarre neutro.'],
    ],
    'FONDOS_TRICEPS' => [
        'source' => 'Dips_-_Triceps_Version', 'equipment' => 'Peso corporal', 'primary' => 'Tríceps', 'secondary' => 'Pectorales · Hombros',
        'seed' => ['name' => 'Fondos en paralelas', 'muscleGroup' => 'Brazo', 'fatigueCoefficient' => '1.20', 'description' => 'Empuje vertical con apoyo en barras paralelas.'],
    ],
    'RUEDA_AB' => [
        'source' => 'Ab_Roller', 'equipment' => 'Rueda abdominal', 'primary' => 'Abdominales', 'secondary' => 'Hombros',
        'seed' => ['name' => 'Rueda abdominal', 'muscleGroup' => 'Core', 'fatigueCoefficient' => '0.80', 'description' => 'Rodamiento hacia delante manteniendo el control del tronco.'],
    ],
    'ELEV_PIERNAS' => [
        'source' => 'Hanging_Leg_Raise', 'equipment' => 'Peso corporal', 'primary' => 'Abdominales', 'secondary' => 'Flexores de cadera',
        'seed' => ['name' => 'Elevación de piernas colgado', 'muscleGroup' => 'Core', 'fatigueCoefficient' => '0.80', 'description' => 'Elevación de las piernas desde una barra fija.'],
    ],
];
