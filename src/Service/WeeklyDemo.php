<?php
declare(strict_types=1);

namespace App\Service;

use DateTimeImmutable;
use RuntimeException;

final class WeeklyDemo
{
    private const STARTER_ROUTINES = ['RUT_INICIAL_A', 'RUT_DESCARGA_B', 'RUT_REVISION_D'];
    private const OLD_DEMO_PLANS = ['Rutina actual de Elena', 'Torso · Hipertrofia', 'Tren inferior · Fuerza'];
    private const STARTER_COACHES = [
        'MATEO' => 'valeria@atletalab.test', 'LUCIA' => 'valeria@atletalab.test',
        'CAMILA' => 'andres@atletalab.test', 'DANIEL' => 'andres@atletalab.test',
    ];

    public function __construct(private readonly TrainingStore $store)
    {
    }

    public function seed(DateTimeImmutable $now, bool $includeStarters = false): array
    {
        (new ExerciseCatalog($this->store))->import();
        $fixture = require CONFIG . 'weekly_demo.php';
        $catalog = array_column($this->store->all('SELECT id, code FROM exercises'), 'id', 'code');
        $objectives = array_column($this->store->all('SELECT id, code FROM objectives'), 'id', 'code');
        $start = TrainingCalendar::week($now)->modify('-21 days');
        $created = [];
        foreach ($fixture['athletes'] as [$key, $email, $title, $type, $objective, $factor, $scenario, $starter]) {
            if ($starter && !$includeStarters) {
                continue;
            }
            $athleteId = $this->account($email, 'ATHLETE', true);
            if (!$athleteId) {
                continue;
            }
            $code = 'SEM-' . $key;
            $createdId = $this->store->forAthlete($athleteId, function () use (
                $athleteId, $key, $code, $title, $starter, $fixture, $type, $catalog, $factor, $objectives, $objective, $start, $now, $scenario,
            ): ?int {
                $person = $this->store->one(
                    'SELECT u.archetypeId, tr.trainerId, rt.code AS trainerRole, t.isDemo AS trainerDemo FROM users u JOIN roles r ON r.id = u.roleId '
                    . 'LEFT JOIN trainer_responsibilities tr ON tr.athleteId = u.id LEFT JOIN users t ON t.id = tr.trainerId '
                    . 'LEFT JOIN roles rt ON rt.id = t.roleId WHERE u.id = ? AND r.code = ? AND u.isDemo = 1',
                    [$athleteId, 'ATHLETE'],
                );
                if (!$person || !$person['archetypeId']) {
                    return null;
                }
                $existing = $this->store->one('SELECT athleteId, isDemo FROM routines WHERE code = ?', [$code]);
                if ($existing) {
                    if ((int)$existing['athleteId'] !== $athleteId || !(bool)$existing['isDemo']) {
                        throw new RuntimeException("El código {$code} está ocupado por otra rutina.");
                    }

                    return null;
                }
                $trainerId = (int)$person['trainerId'];
                if ($starter && $person['trainerId'] === null) {
                    $coach = $this->account(self::STARTER_COACHES[$key], 'TRAINER', true);
                    $admin = $this->account('admin@atletalab.test', 'ADMIN');
                    if (!$coach || !$admin) {
                        return null;
                    }
                    $this->store->assignTrainer($athleteId, $coach, $admin, 'Responsable para el ejemplo semanal.', $now);
                    $trainerId = $coach;
                } elseif ($person['trainerRole'] !== 'TRAINER' || !(bool)$person['trainerDemo']) {
                    return null;
                }
                [$labels, $items] = $this->plan($fixture['plans'][$type], $catalog, $factor);
                $plans = new PlanService($this->store);
                $id = $plans->publish($athleteId, $trainerId, null, [
                    'title' => $title, 'description' => 'Plan semanal de demostración con días de trabajo y recuperación.',
                    'objectiveId' => (int)($objectives[$objective] ?? 0), 'days' => $labels, 'items' => $items,
                ], $start->setTime(6, 0));
                $this->store->db->update('routines', ['code' => $code, 'updatedAt' => TrainingCalendar::utc($now)], ['id' => $id]);
                $this->record($athleteId, $id, $trainerId, $labels, $start, $now, $scenario);
                foreach ($this->store->routines($athleteId, true) as $old) {
                    $initial = $starter && (bool)$old['isDemo'] && in_array($old['code'], self::STARTER_ROUTINES, true)
                        && !$this->store->latestPlan((int)$old['id']);
                    $sample = $key === 'ELENA' && (bool)$old['isDemo'] && in_array($old['title'], self::OLD_DEMO_PLANS, true);
                    if ($initial || $sample) {
                        $plans->retire((int)$old['id'], $trainerId, $trainerId, 'Sustituida por el nuevo ejemplo semanal; conserva sus sesiones.', $now);
                    }
                }

                return $id;
            });
            if ($createdId !== null) {
                $created[$key] = $createdId;
            }
        }

        return $created;
    }

    private function account(string $email, string $role, bool $demo = false): int
    {
        return (int)($this->store->one(
            'SELECT u.id FROM users u JOIN roles r ON r.id = u.roleId WHERE u.email = ? AND r.code = ? AND u.isDemo = ?',
            [$email, $role, (int)$demo],
        )['id'] ?? 0);
    }

    private function plan(array $definition, array $catalog, float $factor): array
    {
        $labels = $items = $previousDays = [];
        foreach ($definition as $day => [$label, $moves]) {
            if (count($moves) < 5 || count($moves) > 6) {
                throw new RuntimeException('Cada día de ejemplo requiere cinco o seis ejercicios.');
            }
            $labels[$day] = $label;
            foreach ($moves as [$code, $sets, $reps, $weight]) {
                if (!isset($catalog[$code])) {
                    throw new RuntimeException("Falta el ejercicio {$code}.");
                }
                foreach ($previousDays[$code] ?? [] as $previous) {
                    $gap = abs($day - $previous);
                    if (min($gap, 7 - $gap) < 2) {
                        throw new RuntimeException("El ejercicio {$code} se repite sin 48 horas aproximadas de recuperación.");
                    }
                }
                $previousDays[$code][] = $day;
                $items[] = [
                    'exerciseId' => (int)$catalog[$code], 'day' => $day, 'sets' => $sets, 'reps' => $reps,
                    'weight' => number_format(round($weight * $factor * 2) / 2, 2, '.', ''),
                ];
            }
        }

        return [$labels, $items];
    }

    private function record(int $athlete, int $routine, int $trainer, array $labels, DateTimeImmutable $first, DateTimeImmutable $now, string $scenario): void
    {
        $sessions = new SessionService($this->store);
        $evaluation = new EvaluationService($this->store);
        $items = $this->store->latestPlan($routine)['snapshot']['items'];
        for ($week = 0; $week < 3; $week++) {
            $monday = $first->modify('+' . $week . ' weeks');
            foreach (array_keys($labels) as $day) {
                $trained = $monday->modify('+' . ($day - 1) . ' days')->setTime(17, 30);
                $entries = [];
                foreach (TrainingSchedule::itemsFor($items, $trained) as $id => $item) {
                    [$reps, $effort] = match ($scenario) {
                        'fatigue', 'deload' => [max(1, $item['reps'] - (2 - $week)), $week === 2 ? '8.8' : '5.2'],
                        'stalled' => [max(1, $item['reps'] - 3), '9.5'],
                        'under' => [max(1, intdiv($item['reps'], 3)), '5.7'],
                        default => [max(1, $item['reps'] - (int)($week === 0)), '5.4'],
                    };
                    $entries[$id] = ['record' => '1', 'rpe' => $effort, 'sets' => array_fill(0, $item['sets'], [
                        'weight' => PlanService::decimal($item['weight']), 'reps' => $reps,
                    ])];
                }
                $sessions->capture($athlete, $routine, [
                    'key' => bin2hex(random_bytes(16)), 'trainedAt' => $trained->format('Y-m-d\TH:i:s'), 'entries' => $entries,
                ], $trained->modify('+5 minutes'));
            }
        }
        $review = $evaluation->evaluate($routine, $trainer, $first->modify('+14 days'), $now);
        if ($scenario === 'deload' && $review['result']['mode'] === 'deload') {
            $loads = array_map(static fn(array $item): string => PlanService::decimal($item['proposed']), $review['result']['adjustments']);
            $evaluation->approve((int)$review['id'], $trainer, $loads, 'Descarga aprobada en el ejemplo por fatiga acumulada.', $now);
        }
    }
}
