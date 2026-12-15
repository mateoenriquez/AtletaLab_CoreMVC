<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Database\Driver\Mysql;
use DateTimeImmutable;
use DomainException;
use Cake\Http\Exception\NotFoundException;

final class PlanService
{
    public function __construct(private readonly TrainingStore $store)
    {
    }

    public function assignments(int $routineId): array
    {
        return $this->store->all(
            'SELECT a.*, e.name FROM routine_exercises a JOIN exercises e ON e.id = a.exerciseId '
            . 'WHERE a.routineId = ? AND a.retiredAt IS NULL ORDER BY a.id', [$routineId],
        );
    }

    public function saveDraft(int $athleteId, int $trainerId, array $post, DateTimeImmutable $now): void
    {
        $this->store->forAthlete($athleteId, function () use ($athleteId, $trainerId, $post, $now): void {
            $athlete = $this->store->athlete($athleteId, $trainerId);
            (new AthleteIntake($this->store))->requireFirstCoach($athleteId, $trainerId, true);
            $templateId = TrainingInput::integer($post['templateId'] ?? null, 1, 2147483647, 'la plantilla');
            $template = $this->templateFor($athlete, $templateId);
            $items = TrainingStore::decode($template['exercises']);
            foreach ($items as $index => &$item) {
                $weight = $post['items'][$index]['weight'] ?? '';
                $item['weight'] = $weight === '' ? '' : self::decimal(TrainingInput::weight($weight));
            }
            unset($item);
            $fields = [
                'authorId' => $trainerId, 'templateId' => $templateId, 'savedAt' => TrainingCalendar::utc($now),
                'payload' => TrainingStore::json([
                    'title' => TrainingInput::text($post['title'] ?? '', 100, 'el título', true),
                    'description' => TrainingInput::text($post['description'] ?? '', 10000, 'la descripción', true),
                    'items' => $items, 'days' => $this->dayLabels($items, $post['days'] ?? []),
                ]),
            ];
            if ($this->store->one('SELECT athleteId FROM program_drafts WHERE athleteId = ?', [$athleteId])) {
                $this->store->db->update('program_drafts', $fields, ['athleteId' => $athleteId]);
            } else {
                $this->store->db->insert('program_drafts', $fields + ['athleteId' => $athleteId]);
            }
        });
    }

    public function templateFor(array $athlete, int $templateId): array
    {
        return $this->store->one('SELECT * FROM program_templates WHERE id = ? AND archetypeId = ? AND isDemo = ? AND isShared = 1',
            [$templateId, (int)$athlete['archetypeId'], (int)$athlete['isDemo']],
        ) ?? throw new \Cake\Http\Exception\NotFoundException('No se encontró la plantilla para este atleta.');
    }

    public function isPersonal(int $routineId, int $athleteId): bool
    {
        $first = $this->store->one('SELECT authorId FROM program_versions WHERE routineId = ? AND versionNo = 1', [$routineId]);

        return $first !== null && (int)$first['authorId'] === $athleteId;
    }

    public function publish(int $athleteId, int $authorId, ?int $routineId, array $post, DateTimeImmutable $now): int
    {
        return $this->store->forAthlete($athleteId, function () use ($athleteId, $authorId, $routineId, $post, $now): int {
            $role = $this->store->one('SELECT r.code FROM users u JOIN roles r ON r.id = u.roleId WHERE u.id = ?', [$authorId])['code'] ?? null;
            if (!in_array($role, ['ADMIN', 'TRAINER', 'ATHLETE'], true) || ($role === 'ATHLETE' && $authorId !== $athleteId)) {
                throw new NotFoundException('No se encontró el atleta.');
            }
            $athlete = $this->store->athlete($athleteId, $role === 'TRAINER' ? $authorId : null);
            $firstCoachedPlan = (new AthleteIntake($this->store))->requireFirstCoach($athleteId, $authorId, $role === 'TRAINER');
            if ($routineId === null && $athlete['trainerId'] === null) {
                $column = $this->store->db->getSchemaCollection()->describe('routines')->getColumn('trainerId');
                if (empty($column['null'])) {
                    throw new DomainException('La base necesita la actualización de AtletaLab para crear rutinas sin entrenador asignado.');
                }
            }
            $previous = null;
            $routine = null;
            if ($routineId !== null) {
                $routine = $this->store->routine($routineId, $athleteId);
                if ($role === 'ATHLETE' && !$this->isPersonal($routineId, $athleteId)) {
                    throw new NotFoundException('No se encontró una rutina personal con ese identificador.');
                }
                $this->store->assertOpen($routine);
                $previous = $this->store->latestPlan($routineId);
                $expected = TrainingInput::integer($post['planVersion'] ?? 0, 0, 2147483647, 'la versión del plan');
                if ((int)($previous['id'] ?? 0) !== $expected) {
                    throw new DomainException('El plan cambió mientras lo editabas. Abre la versión vigente antes de guardar.');
                }
                if (($previous['snapshot']['phase'] ?? '') === 'deload') {
                    throw new DomainException('Confirma el retorno o el ajuste de carga desde la evaluación antes de modificar el plan.');
                }
            }
            $objectiveId = TrainingInput::integer($post['objectiveId'] ?? null, 1, 2147483647, 'el objetivo');
            $rules = $this->rules((int)$athlete['archetypeId'], $objectiveId);
            $title = TrainingInput::text($post['title'] ?? null, 100, 'el título');
            $description = TrainingInput::text($post['description'] ?? '', 10000, 'la descripción', true);
            $items = $this->items($post['items'] ?? null, $rules);
            $days = $this->dayLabels($items, $post['days'] ?? []);
            $signature = self::structure($items);
            $nowUtc = TrainingCalendar::utc($now);
            $reason = $routine === null ? 'Plan inicial' : TrainingInput::reason($post['reason'] ?? null);
            $isDemo = (int)($routine['isDemo'] ?? $athlete['isDemo']);
            $limit = 0;
            if ($role === 'TRAINER' && ($post['maxAutoIncrease'] ?? '') !== '') {
                $limit = TrainingInput::weight($post['maxAutoIncrease']);
                if ($limit > 10000) {
                    throw new DomainException('El límite de aumento automático debe estar entre 0 y 100 %. Usa hasta dos decimales.');
                }
            }
            $sharedTitle = $role === 'TRAINER' ? TrainingInput::text($post['templateTitle'] ?? '', 100, 'el nombre público de la plantilla', true) : '';
            $templateId = (int)($routine['templateVersionId'] ?? 0);
            if ($routine === null && $role === 'TRAINER' && !empty($post['templateId'])) {
                $templateId = TrainingInput::integer($post['templateId'], 1, 2147483647, 'la plantilla');
                $template = $this->templateFor($athlete, $templateId);
                if (!$this->matchesTemplate($template, $rules, $signature)) {
                    throw new DomainException('Usa los ejercicios, series y metas de la plantilla o crea un plan propio.');
                }
            } elseif ($firstCoachedPlan) {
                $templateId = $this->initialTemplate($rules, $signature, $isDemo, $sharedTitle);
            } else {
                $templateId = $this->resolveTemplate($templateId, $isDemo, $rules, $signature, $title, $sharedTitle);
            }
            if ($routine === null) {
                $routineId = $this->store->insert('routines', [
                    'code' => 'R-' . strtoupper(bin2hex(random_bytes(8))), 'title' => $title, 'description' => $description,
                    'athleteId' => $athleteId, 'trainerId' => $athlete['trainerId'], 'objectiveId' => $objectiveId,
                    'templateVersionId' => $templateId, 'isDemo' => $isDemo, 'createdAt' => $nowUtc, 'updatedAt' => $nowUtc,
                ]);
            } else {
                $this->store->db->update('routines', [
                    'title' => $title, 'description' => $description, 'objectiveId' => $objectiveId,
                    'templateVersionId' => $templateId, 'updatedAt' => $nowUtc,
                ], ['id' => $routineId]);
            }

            $currentItems = array_column($this->assignments($routineId), null, 'id');
            $published = [];
            foreach ($items as $item) {
                $id = $item['id'];
                if ($id && (!isset($currentItems[$id]) || isset($published[$id]))) {
                    throw new DomainException('Una asignación ya no está disponible en este plan.');
                }
                $fields = [
                    'targetSets' => $item['sets'], 'targetReps' => $item['reps'],
                    'currentWeight' => self::decimal($item['weight']), 'projectedWeight' => self::decimal($item['weight']),
                ];
                if ($id && (int)$currentItems[$id]['exerciseId'] === $item['exerciseId']) {
                    $this->store->db->update('routine_exercises', $fields, ['id' => $id]);
                } else {
                    $id = $this->store->insert('routine_exercises', $fields + ['exerciseId' => $item['exerciseId'], 'routineId' => $routineId]);
                }
                unset($item['id']);
                $item['key'] = self::signature($item, $rules);
                $published[$id] = $item;
            }
            foreach (array_diff_key($currentItems, $published) as $id => $item) {
                $this->store->db->update('routine_exercises', [
                    'retiredAt' => $nowUtc, 'retiredBy' => $authorId, 'retireReason' => $reason,
                ], ['id' => $id]);
            }
            $snapshot = [
                'rules' => $rules, 'items' => $published, 'phase' => 'normal', 'demo' => (bool)$isDemo,
                'templateId' => $templateId, 'templateCompatible' => true,
            ];
            if ($days) {
                $snapshot['days'] = $days;
            }
            if ($limit > 0) {
                $snapshot['autoProgression'] = [
                    'trainerId' => $authorId, 'maxBasisPoints' => $limit, 'responsibilityVersion' => $this->store->responsibilityVersion($athleteId),
                ];
            }
            $this->store->publish($routineId, $authorId, $snapshot, $reason, $nowUtc, $nowUtc);
            if ($routine === null && $role === 'TRAINER') {
                $this->store->db->delete('program_drafts', ['athleteId' => $athleteId, 'templateId' => $templateId]);
            }

            return $routineId;
        });
    }

    private function initialTemplate(array $rules, array $structure, int $demo, string $title): int
    {
        $key = TrainingStore::json([$rules['archetypeId'], $rules['objectiveId'], $structure]);
        $code = 'INI-' . strtoupper(substr(hash('sha256', $key), 0, 24));
        $title = $title !== '' ? $title : mb_substr('Estructura inicial · ' . $rules['objective'] . ' · ' . $rules['archetype'], 0, 100);
        $mysql = $this->store->db->getDriver() instanceof Mysql;
        $conflict = $mysql ? ' ON DUPLICATE KEY UPDATE id = id' : ' ON CONFLICT(code, versionNo, isDemo) DO NOTHING';
        $this->store->db->execute(
            'INSERT INTO program_templates (code, versionNo, title, archetypeId, objectiveId, isDemo, isShared, exercises) '
            . 'VALUES (?, 1, ?, ?, ?, ?, 1, ?)' . $conflict,
            [$code, $title, $rules['archetypeId'], $rules['objectiveId'], $demo, TrainingStore::json($structure)],
        );
        $template = $this->store->one(
            'SELECT * FROM program_templates WHERE code = ? AND versionNo = 1 AND isDemo = ?' . ($mysql ? ' FOR UPDATE' : ''), [$code, $demo],
        );
        if (!$template || !$this->matchesTemplate($template, $rules, $structure)) {
            throw new DomainException('No se encontró la estructura inicial compatible.');
        }

        return (int)$template['id'];
    }

    private function resolveTemplate(int $templateId, int $demo, array $rules, array $structure, string $title, string $sharedTitle): int
    {
        $current = $templateId ? $this->store->one('SELECT * FROM program_templates WHERE id = ?', [$templateId]) : null;
        $code = $current['code'] ?? 'PLAN-' . strtoupper(bin2hex(random_bytes(5)));
        $next = 1;
        if ($current) {
            $lock = $this->store->db->getDriver() instanceof Mysql ? ' FOR UPDATE' : '';
            $family = $this->store->all(
                'SELECT * FROM program_templates WHERE code = ? AND isDemo = ? ORDER BY versionNo' . $lock, [$code, $demo],
            );
            foreach ($family as $version) {
                $next = (int)$version['versionNo'] + 1;
                if (!$this->matchesTemplate($version, $rules, $structure)) {
                    continue;
                }
                if ($sharedTitle !== '' && !(bool)$version['isShared']) {
                    $this->store->db->update('program_templates', ['title' => $sharedTitle, 'isShared' => 1], ['id' => (int)$version['id']]);
                }

                return (int)$version['id'];
            }
        }

        return $this->store->insert('program_templates', [
            'code' => $code, 'versionNo' => $next, 'title' => $sharedTitle !== '' ? $sharedTitle : $title,
            'archetypeId' => $rules['archetypeId'], 'objectiveId' => $rules['objectiveId'], 'isDemo' => $demo,
            'isShared' => (int)($sharedTitle !== ''), 'exercises' => TrainingStore::json($structure),
        ]);
    }

    private function matchesTemplate(array $template, array $rules, array $structure): bool
    {
        return (int)$template['archetypeId'] === $rules['archetypeId']
            && (int)$template['objectiveId'] === $rules['objectiveId']
            && self::structure(TrainingStore::decode($template['exercises'])) === $structure;
    }

    public function retire(int $routineId, int $actorId, ?int $trainerId, mixed $reason, DateTimeImmutable $now): void
    {
        $routine = $this->store->routine($routineId, trainerId: $trainerId);
        $this->store->forAthlete((int)$routine['athleteId'], function () use ($routineId, $actorId, $trainerId, $reason, $now): void {
            $current = $this->store->routine($routineId, trainerId: $trainerId);
            if ($current['retiredAt'] !== null) {
                return;
            }
            $this->store->db->update('routines', [
                'retiredAt' => TrainingCalendar::utc($now), 'retiredBy' => $actorId, 'retireReason' => TrainingInput::reason($reason),
            ], ['id' => $routineId]);
        });
    }

    public function retireAssignment(int $id, int $actorId, mixed $reason, DateTimeImmutable $now): void
    {
        $item = $this->store->one('SELECT a.*, r.athleteId FROM routine_exercises a JOIN routines r ON r.id = a.routineId WHERE a.id = ?', [$id]);
        if (!$item) {
            throw new \Cake\Http\Exception\NotFoundException('No se encontró la asignación.');
        }
        $this->store->forAthlete((int)$item['athleteId'], function () use ($item, $id, $actorId, $reason, $now): void {
            $at = TrainingCalendar::utc($now);
            $reason = TrainingInput::reason($reason);
            $this->store->db->update('routine_exercises', ['retiredAt' => $at, 'retiredBy' => $actorId, 'retireReason' => $reason], ['id' => $id, 'retiredAt IS' => null]);
            $version = $this->store->latestPlan((int)$item['routineId']);
            if ($version && isset($version['snapshot']['items'][$id])) {
                $snapshot = $version['snapshot'];
                unset($snapshot['items'][$id]);
                $snapshot['templateCompatible'] = false;
                $this->store->publish((int)$item['routineId'], $actorId, $snapshot, $reason, $at, $at);
            }
        });
    }

    private function rules(int $archetypeId, int $objectiveId): array
    {
        $archetype = $this->store->one('SELECT * FROM archetypes WHERE id = ?', [$archetypeId]);
        $objective = $this->store->one('SELECT * FROM objectives WHERE id = ?', [$objectiveId]);
        if (!$archetype || !$objective) {
            throw new DomainException('El atleta necesita un arquetipo y un objetivo válido para publicar el plan.');
        }
        $defaults = ['INICIAL' => 3, 'INTERMEDIO' => 4, 'AVANZADO' => 6];
        $success = (float)$objective['minSuccessRate'];

        return [
            'archetypeId' => $archetypeId, 'objectiveId' => $objectiveId, 'archetype' => $archetype['name'], 'objective' => $objective['name'],
            'repMin' => (int)$objective['targetRepMin'], 'repMax' => (int)$objective['targetRepMax'],
            'rpeLimit' => (float)$archetype['rpeLimit'], 'maxFatigueThreshold' => (float)$archetype['maxFatigueThreshold'],
            'plateauFailures' => (int)($archetype['plateauFailures'] ?? $defaults[$archetype['code']] ?? 4),
            'incPercentage' => (float)$archetype['incPercentage'], 'deloadPercentage' => (float)$archetype['deloadPercentage'],
            'stagnationPenalty' => (float)$archetype['stagnationPenalty'], 'minSuccessRate' => $success,
            'minDeficientRate' => (float)($objective['minDeficientRate'] ?? min(50, $success - 1)),
        ];
    }

    private function items(mixed $raw, array $rules): array
    {
        if (!is_array($raw) || count($raw) > 30) {
            throw new DomainException('Publica un plan de hasta 30 asignaciones.');
        }
        $items = [];
        foreach ($raw as $row) {
            if (!is_array($row)) {
                throw new DomainException('Revisa los ejercicios del plan.');
            }
            if (empty($row['exerciseId']) || ($row['remove'] ?? '') === '1') {
                continue;
            }
            $exerciseId = TrainingInput::integer($row['exerciseId'], 1, 2147483647, 'el ejercicio');
            $day = $row['day'] ?? '';
            $weekday = $day === '' ? [] : ['day' => TrainingInput::integer($day, 1, 7, 'el día de entrenamiento')];
            $items[] = [
                'id' => TrainingInput::integer($row['id'] ?? 0, 0, 2147483647, 'la asignación'), 'exerciseId' => $exerciseId,
                'sets' => TrainingInput::integer($row['sets'] ?? null, 1, 50, 'las series del plan'),
                'reps' => TrainingInput::integer($row['reps'] ?? null, $rules['repMin'], $rules['repMax'], 'las repeticiones dentro del rango del objetivo'),
                'weight' => TrainingInput::weight($row['weight'] ?? null),
            ] + $weekday;
        }
        if ($items === []) {
            throw new DomainException('Agrega al menos un ejercicio antes de publicar.');
        }
        if (TrainingSchedule::scheduled($items) && count(array_column($items, 'day')) !== count($items)) {
            throw new DomainException('Asigna un día a todos los ejercicios del plan semanal.');
        }

        $exerciseIds = array_values(array_unique(array_column($items, 'exerciseId')));
        $placeholders = implode(',', array_fill(0, count($exerciseIds), '?'));
        $exercises = array_column($this->store->all(
            'SELECT id, name, fatigueCoefficient FROM exercises WHERE id IN (' . $placeholders . ')',
            $exerciseIds,
        ), null, 'id');
        if (count($exercises) !== count($exerciseIds)) {
            throw new DomainException('Uno de los ejercicios no está disponible.');
        }

        return array_map(static fn(array $item): array => $item + [
            'name' => $exercises[$item['exerciseId']]['name'],
            'coefficient' => (float)$exercises[$item['exerciseId']]['fatigueCoefficient'],
        ], $items);
    }

    private function dayLabels(array $items, mixed $raw): array
    {
        if (!is_array($raw)) {
            throw new DomainException('Revisa los nombres de los días del plan.');
        }
        $days = [];
        foreach (array_unique(array_column($items, 'day')) as $day) {
            $label = TrainingInput::text($raw[$day] ?? '', 60, 'el nombre del día', true);
            if ($label !== '') {
                $days[$day] = $label;
            }
        }

        return $days;
    }

    public static function structure(array $items): array
    {
        return array_values(array_map(static fn(array $item): array => [
            'exerciseId' => $item['exerciseId'], 'sets' => $item['sets'], 'reps' => $item['reps'],
        ] + (isset($item['day']) ? ['day' => (int)$item['day']] : []), $items));
    }

    public static function signature(array $item, array $rules): string
    {
        $signature = [
            $item['exerciseId'], $item['sets'], $item['reps'], $item['weight'], $item['coefficient'],
            $rules['archetypeId'], $rules['objectiveId'], $rules['rpeLimit'],
        ];
        if (isset($item['day'])) {
            $signature[] = $item['day'];
        }

        return hash('sha256', TrainingStore::json($signature));
    }

    public static function decimal(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
