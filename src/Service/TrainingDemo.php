<?php
declare(strict_types=1);

namespace App\Service;

use DateTimeImmutable;
use RuntimeException;

final class TrainingDemo
{
    public const FEEDBACK_TEMPLATE = 'DEMO-HIP-INTERMEDIO';

    private const PEOPLE = [
        'entrenador' => ['Sara', 'Paredes'],
        'atleta1' => ['Alba', 'Cevallos'],
        'atleta2' => ['Bruno', 'Vera'],
        'atleta3' => ['Clara', 'Aguirre'],
        'atleta4' => ['David', 'Molina'],
        'atleta5' => ['Elena', 'Rosero'],
    ];
    private const FEEDBACK_PEOPLE = [
        'intermedio1' => ['Irene', 'Ejemplo'],
        'intermedio2' => ['Javier', 'Ejemplo'],
        'intermedio3' => ['Marta', 'Ejemplo'],
    ];
    private const FEEDBACK = [
        ['PRESS_BANCA', 3, 10, '35.00'], ['REMO_POLEA', 3, 10, '25.00'],
        ['SENTADILLA_GOBLET', 2, 10, '16.00'], ['PESO_RUMANO', 2, 10, '30.00'],
    ];
    private const UPPER = [
        ['PRESS_BANCA', 3, 10, '30.00'], ['JALON_PECHO', 3, 10, '25.00'],
        ['PRESS_HOMBRO_MANC', 2, 10, '10.00'], ['CURL_MARTILLO', 2, 10, '8.00'],
    ];
    private const TECHNIQUE = [
        ['PRESS_INCL_MANC', 3, 10, '14.00'], ['REMO_POLEA', 3, 10, '25.00'],
        ['ELEV_LATERAL', 2, 10, '6.00'], ['EXT_TRICEPS', 2, 10, '12.00'],
    ];
    private const LOWER = [
        ['SENTADILLA', 3, 10, '35.00'], ['PRENSA_PIERNA', 3, 10, '45.00'],
        ['CURL_FEMORAL', 2, 10, '16.00'], ['GEMELOS', 2, 10, '20.00'],
    ];
    private const STRENGTH = [
        ['SENTADILLA', 3, 5, '40.00'], ['PESO_RUMANO', 3, 5, '35.00'],
        ['PRENSA_PIERNA', 2, 6, '50.00'], ['CURL_FEMORAL', 2, 6, '18.00'],
        ['GEMELOS', 2, 6, '22.00'],
    ];

    public function __construct(private readonly TrainingStore $store)
    {
    }

    public function seed(DateTimeImmutable $now): bool
    {
        return $this->store->db->transactional(function () use ($now): int {
            (new ExerciseCatalog($this->store))->import();
            $catalog = array_column($this->store->all('SELECT id, code FROM exercises'), 'id', 'code');
            $archetype = (int)($this->store->one('SELECT id FROM archetypes WHERE code = ?', ['INICIAL'])['id'] ?? 0);
            $objectives = array_column($this->store->all('SELECT id, code FROM objectives'), 'id', 'code');
            $hypertrophy = (int)($objectives['HIPERTROFIA'] ?? 0);
            $strength = (int)($objectives['FUERZA'] ?? 0);
            if (min($archetype, $hypertrophy, $strength) < 1) {
                throw new RuntimeException('Faltan los catálogos deportivos base.');
            }

            if ($this->store->one('SELECT id FROM program_templates WHERE code = ? AND isDemo = 1', ['DEMO-CONSOLIDACION'])) {
                foreach (self::PEOPLE as $key => [, $lastName]) {
                    $this->store->db->update('users', ['lastName' => $lastName], [
                        'email' => 'demo.' . $key . '@atletalab.test', 'isDemo' => 1, 'lastName' => 'Demostración',
                    ]);
                }
                if ($this->store->one('SELECT id FROM program_templates WHERE code = ? AND isDemo = 1', ['DEMO-PIERNA-V2'])) {
                    return 0;
                }
                $assigned = $this->store->one('SELECT a.id AS athleteId, t.id AS trainerId FROM users a JOIN trainer_responsibilities tr ON tr.athleteId = a.id '
                    . 'JOIN users t ON t.id = tr.trainerId JOIN roles rt ON rt.id = t.roleId JOIN roles ra ON ra.id = a.roleId '
                    . "WHERE a.email = ? AND a.isDemo = 1 AND ra.code = 'ATHLETE' AND t.email = ? AND t.isDemo = 1 AND rt.code = 'TRAINER'",
                    ['demo.atleta5@atletalab.test', 'demo.entrenador@atletalab.test']);
                if (!$assigned) {
                    return 0;
                }
                $this->activeExamples((int)$assigned['athleteId'], (int)$assigned['trainerId'], $catalog, $archetype, $hypertrophy, $strength, $now);

                return 1;
            }

            $roles = array_column($this->store->all('SELECT id, code FROM roles'), 'id', 'code');
            $admin = (int)($this->store->one('SELECT id FROM users WHERE roleId = ? ORDER BY id LIMIT 1', [(int)($roles['ADMIN'] ?? 0)])['id'] ?? 0);
            if (min($admin, (int)($roles['TRAINER'] ?? 0), (int)($roles['ATHLETE'] ?? 0)) < 1) {
                throw new RuntimeException('Faltan los roles base o una cuenta administradora.');
            }
            $trainer = $this->user('entrenador', (int)$roles['TRAINER'], null);
            $athletes = [];
            for ($position = 1; $position <= 5; $position++) {
                $id = $this->user('atleta' . $position, (int)$roles['ATHLETE'], $archetype);
                $this->store->assignTrainer($id, $trainer, $admin, 'Cuenta sintética para demostración', $now);
                $athletes[] = $id;
            }

            $origin = TrainingCalendar::week($now)->modify('-7 days');
            $plans = new PlanService($this->store);
            $evaluations = new EvaluationService($this->store);
            $upperTemplate = null;
            foreach ([
                ['DEMO-CONSOLIDACION', 'Torso · Hipertrofia', self::UPPER, [9, 9, 10, 9], ['completed', 'completed', 'completed', 'completed']],
                ['DEMO-EMPATE', 'Torso · Técnica y control', self::TECHNIQUE, [9, 9, 10, 9], ['completed', 'completed', 'completed', 'completed']],
                ['DEMO-FATIGA', 'Piernas · Hipertrofia', self::LOWER, [7, 8, 6, 5], ['completed', 'completed', 'fatigue', 'other']],
            ] as [$code, $title, $definition, $reps, $outcomes]) {
                $items = $this->items($catalog, $definition);
                $templateId = $this->template($code, $title, $archetype, $hypertrophy, $items);
                $upperTemplate ??= $templateId;
                foreach ($reps as $i => $actual) {
                    $routineId = $plans->publish($athletes[$i], $trainer, null, [
                        'title' => $title, 'objectiveId' => $hypertrophy, 'templateId' => $templateId, 'items' => $items,
                    ], $origin->setTime(7, 0));
                    $day = $code === 'DEMO-CONSOLIDACION' ? 1 : ($code === 'DEMO-EMPATE' ? 3 : 5);
                    $this->record($athletes[$i], $routineId, $origin->modify('+' . $day . ' days')->setTime(12, 0), $actual, '7.0');
                    $evaluations->close($routineId, $trainer, $outcomes[$i], $now);
                }
            }
            $this->activeExamples($athletes[4], $trainer, $catalog, $archetype, $hypertrophy, $strength, $now, $upperTemplate);

            return 1;
        }) === 1;
    }

    public function seedFeedback(DateTimeImmutable $now): bool
    {
        return $this->store->db->transactional(function () use ($now): int {
            if ($this->store->one('SELECT id FROM program_templates WHERE code = ? AND isDemo = 1', [self::FEEDBACK_TEMPLATE])) {
                return 0;
            }

            $trainer = $this->store->one("SELECT u.id FROM users u JOIN roles r ON r.id = u.roleId WHERE u.email = ? AND u.isDemo = 1 AND r.code = 'TRAINER'",
                ['demo.entrenador@atletalab.test']);
            $admin = $this->store->one("SELECT u.id FROM users u JOIN roles r ON r.id = u.roleId WHERE r.code = 'ADMIN' ORDER BY u.id LIMIT 1");
            $athleteRole = $this->store->one('SELECT id FROM roles WHERE code = ?', ['ATHLETE']);
            $archetype = $this->store->one('SELECT id FROM archetypes WHERE code = ?', ['INTERMEDIO']);
            $objective = $this->store->one('SELECT id FROM objectives WHERE code = ?', ['HIPERTROFIA']);
            if (!$trainer || !$admin || !$athleteRole || !$archetype || !$objective) {
                throw new RuntimeException('Faltan el entrenador sintético o los catálogos para la demostración de retroalimentación.');
            }
            $trainerId = (int)$trainer['id'];
            $objectiveId = (int)$objective['id'];
            $archetypeId = (int)$archetype['id'];
            $title = 'Cuerpo completo · Hipertrofia intermedia';
            $catalog = array_column($this->store->all('SELECT id, code FROM exercises'), 'id', 'code');
            $items = $this->items($catalog, self::FEEDBACK);
            $templateId = $this->template(self::FEEDBACK_TEMPLATE, $title, $archetypeId, $objectiveId, $items);
            $week = TrainingCalendar::week($now)->modify('-7 days');
            $plans = new PlanService($this->store);
            $evaluations = new EvaluationService($this->store);

            foreach ([1 => 9, 2 => 10, 3 => 10] as $position => $reps) {
                $athleteId = $this->user('intermedio' . $position, (int)$athleteRole['id'], $archetypeId);
                $this->store->assignTrainer($athleteId, $trainerId, (int)$admin['id'], 'Caso sintético de retroalimentación.', $now);
                $routineId = $plans->publish($athleteId, $trainerId, null, [
                    'title' => $title, 'objectiveId' => $objectiveId, 'templateId' => $templateId, 'items' => $items,
                ], $week->setTime(7, 0));
                foreach ([1, 4] as $day) {
                    $this->record($athleteId, $routineId, $week->modify('+' . $day . ' days')->setTime(17, 0), $reps, '6.0');
                }
                if ($position === 3) {
                    $evaluations->evaluate($routineId, $trainerId, $week, $now);
                } else {
                    $evaluations->close($routineId, $trainerId, 'completed', $now);
                }
            }

            return 1;
        }) === 1;
    }

    private function activeExamples(int $athlete, int $trainer, array $catalog, int $archetype, int $hypertrophy, int $strength, DateTimeImmutable $now, ?int $upperTemplate = null): void
    {
        $start = TrainingCalendar::week($now)->modify('-21 days');
        $plans = new PlanService($this->store);
        $upper = $this->items($catalog, self::UPPER);
        $lower = $this->items($catalog, self::STRENGTH);
        $upperTemplate ??= $this->template('DEMO-TORSO-V2', 'Torso · Hipertrofia', $archetype, $hypertrophy, $upper);
        $lowerTemplate = $this->template('DEMO-PIERNA-V2', 'Tren inferior · Fuerza', $archetype, $strength, $lower);
        foreach ([
            ['Torso · Hipertrofia', $hypertrophy, $upperTemplate, $upper, 1, [8, 10, 4]],
            ['Tren inferior · Fuerza', $strength, $lowerTemplate, $lower, 3, [4, 5, 6]],
        ] as [$title, $objective, $template, $items, $day, $progress]) {
            $routine = $plans->publish($athlete, $trainer, null, [
                'title' => $title, 'objectiveId' => $objective, 'templateId' => $template, 'items' => $items,
            ], $start->setTime(7, 0));
            foreach ($progress as $week => $reps) {
                $trained = $start->modify('+' . ($week * 7 + $day) . ' days')->setTime(17, 0);
                $this->record($athlete, $routine, $trained, $reps, '6.5');
            }
            (new EvaluationService($this->store))->evaluate($routine, $trainer, $start->modify('+14 days'), $now);
        }
    }

    private function record(int $athlete, int $routine, DateTimeImmutable $trained, int $reps, string $rpe): void
    {
        $entries = [];
        foreach ($this->store->latestPlan($routine)['snapshot']['items'] as $assignment => $item) {
            $entries[$assignment] = [
                'record' => '1', 'rpe' => $rpe,
                'sets' => array_fill(0, $item['sets'], ['weight' => PlanService::decimal($item['weight']), 'reps' => $reps]),
            ];
        }
        (new SessionService($this->store))->capture($athlete, $routine, [
            'key' => bin2hex(random_bytes(16)), 'trainedAt' => $trained->format('Y-m-d\TH:i:s'), 'entries' => $entries,
        ], $trained->modify('+10 minutes'));
    }

    private function items(array $catalog, array $definition): array
    {
        return array_map(static function (array $row) use ($catalog): array {
            [$code, $sets, $reps, $weight] = $row;
            if (!isset($catalog[$code])) {
                throw new RuntimeException("Falta el ejercicio {$code}.");
            }

            return ['exerciseId' => (int)$catalog[$code], 'sets' => $sets, 'reps' => $reps, 'weight' => $weight];
        }, $definition);
    }

    private function user(string $email, int $role, ?int $archetype): int
    {
        [$name, $lastName] = self::PEOPLE[$email] ?? self::FEEDBACK_PEOPLE[$email];
        $address = 'demo.' . $email . '@atletalab.test';
        if ($this->store->one('SELECT id FROM users WHERE email = ?', [$address])) {
            throw new RuntimeException("La cuenta {$address} ya existe. Se conserva su configuración.");
        }

        return $this->store->insert('users', [
            'email' => $address, 'firstName' => $name, 'lastName' => $lastName,
            'password' => '*',
            'birthDate' => '1998-01-10', 'roleId' => $role, 'archetypeId' => $archetype, 'isDemo' => true,
        ]);
    }

    private function template(string $code, string $title, int $archetype, int $objective, array $items): int
    {
        return $this->store->insert('program_templates', [
            'code' => $code, 'title' => $title, 'versionNo' => 1, 'archetypeId' => $archetype, 'objectiveId' => $objective,
            'isDemo' => true, 'isShared' => true, 'exercises' => TrainingStore::json(PlanService::structure($items)),
        ]);
    }
}
