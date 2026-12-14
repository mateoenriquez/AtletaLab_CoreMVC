<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Http\Exception\NotFoundException;
use DateTimeImmutable;
use DomainException;

final class EvaluationService
{
    public function __construct(private readonly TrainingStore $store, private readonly TrainingEngine $engine = new TrainingEngine())
    {
    }

    public function evaluate(int $routineId, int $trainerId, DateTimeImmutable $week, DateTimeImmutable $now): array
    {
        $routine = $this->store->routine($routineId, trainerId: $trainerId);

        return $this->store->forAthlete((int)$routine['athleteId'], function () use ($routineId, $trainerId, $week, $now): array {
            return $this->record($this->store->routine($routineId, trainerId: $trainerId), $trainerId, $week, $now);
        });
    }

    public function record(array $routine, int $authorId, DateTimeImmutable $week, DateTimeImmutable $now): array
    {
        if ($week >= TrainingCalendar::week($now)) {
            throw new DomainException('La semana debe haber terminado para guardar una evaluación.');
        }
        ['result' => $result, 'evidence' => $evidence] = $this->preview($routine, $week);

        return $this->recordResult($routine, $authorId, $week, $now, $result, $evidence);
    }

    private function recordResult(array $routine, int $authorId, DateTimeImmutable $week, DateTimeImmutable $now, array $result, array $evidence): array
    {
        $routineId = (int)$routine['id'];
        $fingerprint = hash('sha256', TrainingStore::json([$evidence, $result]));
        $weekStart = $week->format('Y-m-d');
        $latest = $this->store->latestEvaluation($routineId, $weekStart);
        if ($latest && $latest['fingerprint'] === $fingerprint) {
            return $latest;
        }
        $at = TrainingCalendar::utc($now);
        $id = $this->store->insert('training_evaluations', [
            'routineId' => $routineId, 'authorId' => $authorId, 'weekStart' => $weekStart,
            'versionNo' => (int)($latest['versionNo'] ?? 0) + 1,
            'fingerprint' => $fingerprint, 'recordedAt' => $at, 'result' => TrainingStore::json($result),
        ]);
        if ($latest && (int)$routine['finalEvaluationId'] === (int)$latest['id']) {
            $this->store->db->update('routines', self::closingMetrics($routine['closeReason'], ['id' => $id, 'result' => $result]), ['id' => $routineId]);
        } elseif ($routine['closedAt'] === null && $routine['retiredAt'] === null && $routine['status'] !== 'Completada') {
            $newer = $this->store->one('SELECT id FROM training_evaluations WHERE routineId = ? AND weekStart > ? LIMIT 1', [$routineId, $weekStart]);
            $current = $this->store->latestPlan($routineId);
            if (!$newer && $current && (int)$current['id'] === $result['planId']) {
                $stagnant = in_array('stagnant', array_column($result['items'], 'trend'), true);
                $status = $current['snapshot']['phase'] === 'deload'
                    ? 'En Descarga' : ($stagnant ? 'Estancada' : 'Activa');
                $this->store->db->update('routines', ['status' => $status, 'effectivenessScore' => $result['per']], ['id' => $routineId]);
            }
        }

        return $this->store->latestEvaluation($routineId, $weekStart);
    }

    public function preview(array $routine, DateTimeImmutable $week): array
    {
        $routineId = (int)$routine['id'];
        $weeklyStart = TrainingCalendar::utc($week);
        $weeklyEnd = TrainingCalendar::utc($week->modify('+7 days'));
        $own = [];
        $other = [];
        $weekly = [];
        $evidence = [];
        $sessions = $this->store->sessions(
            (int)$routine['athleteId'],
            before: $weeklyEnd,
            after: $weeklyStart,
            includeEarlierRoutineId: $routineId,
        );
        foreach ($sessions as $session) {
            if ((bool)$session['snapshot']['demo'] !== (bool)$routine['isDemo']) {
                continue;
            }
            $session['ownRoutine'] = (int)$session['routineId'] === $routineId;
            $evidence[] = (int)$session['revisionId'];
            if ((bool)$session['isVoid']) {
                continue;
            }
            if ($session['trainedAt'] >= $weeklyStart) {
                $weekly[] = $session;
            }
            if ($session['ownRoutine']) {
                $own[] = $session;
            } elseif ($session['trainedAt'] >= $weeklyStart) {
                $other[] = $session;
            }
        }
        $result = $this->engine->evaluate($this->store->versions($routineId), $own, $other, $week);

        return compact('result', 'evidence', 'weekly');
    }

    public function recalculate(int $athleteId, int $changedRoutineId, int $authorId, DateTimeImmutable $from, DateTimeImmutable $now): void
    {
        $fromWeek = TrainingCalendar::week($from);
        $weekStart = $fromWeek->format('Y-m-d');
        $periods = $this->store->all(
            'SELECT DISTINCT e.routineId, e.weekStart FROM training_evaluations e JOIN routines r ON r.id = e.routineId '
            . 'WHERE r.athleteId = ? AND (e.weekStart = ? OR (e.routineId = ? AND e.weekStart > ?)) ORDER BY e.weekStart, e.routineId',
            [$athleteId, $weekStart, $changedRoutineId, $weekStart],
        );
        foreach ($periods as $period) {
            $week = new DateTimeImmutable($period['weekStart'], TrainingCalendar::local());
            $this->record($this->store->routine((int)$period['routineId'], $athleteId), $authorId, $week, $now);
        }
        $routine = $this->store->routine($changedRoutineId, $athleteId);
        if ($routine['closedAt'] !== null) {
            $cutoff = TrainingCalendar::week(TrainingCalendar::fromUtc($routine['closedAt']));
            if ($fromWeek < $cutoff) {
                $final = $this->lastCompleteNormalEvaluation($routine, $authorId, $cutoff, $now);
                $this->store->db->update('routines', self::closingMetrics($routine['closeReason'], $final), ['id' => $changedRoutineId]);
            }
        }
    }

    public function canApprove(array $routine, array $evaluation): bool
    {
        if ($routine['retiredAt'] !== null || $routine['closedAt'] !== null || $routine['status'] === 'Completada'
            || $evaluation['result']['adjustments'] === []) {
            return false;
        }
        $routineId = (int)$routine['id'];
        $plan = $this->store->latestPlan($routineId);
        $latest = $this->store->one('SELECT id FROM training_evaluations WHERE routineId = ? AND result IS NOT NULL '
            . 'ORDER BY weekStart DESC, versionNo DESC LIMIT 1', [$routineId]);

        return $plan !== null && $latest !== null
            && (int)$latest['id'] === (int)$evaluation['id']
            && (int)$plan['id'] === $evaluation['result']['planId']
            && !$this->store->one('SELECT id FROM training_approvals WHERE evaluationId = ?', [(int)$evaluation['id']]);
    }

    public function approve(int $evaluationId, int $trainerId, mixed $weights, mixed $note, DateTimeImmutable $now, bool $autoReturn = false): int
    {
        $row = $this->store->one('SELECT * FROM training_evaluations WHERE id = ?', [$evaluationId]);
        if (!$row) {
            throw new NotFoundException('No se encontró la evaluación.');
        }
        $evaluation = TrainingStore::evaluationRow($row);
        $routine = $this->store->routine((int)$row['routineId'], trainerId: $trainerId);

        return $this->store->forAthlete((int)$routine['athleteId'], function () use ($evaluation, $trainerId, $routine, $weights, $note, $now, $autoReturn): int {
            $routine = $this->store->routine((int)$routine['id'], trainerId: $trainerId);
            $approved = $this->store->one('SELECT planVersionId FROM training_approvals WHERE evaluationId = ?', [(int)$evaluation['id']]);
            if ($approved) {
                return (int)$approved['planVersionId'];
            }
            if (!$this->canApprove($routine, $evaluation)) {
                throw new DomainException('La propuesta perdió vigencia. Consulta la última evaluación.');
            }
            $result = $evaluation['result'];
            if (!is_array($weights) || array_diff_key($weights, $result['adjustments']) !== []) {
                throw new DomainException('Confirma únicamente los pesos de la propuesta.');
            }
            $version = $this->store->latestPlan((int)$routine['id']);
            if ($result['mode'] === 'return' && !$this->returnDue($version, $now)) {
                throw new DomainException('El periodo de descarga sigue vigente.');
            }
            $loads = [];
            $changed = false;
            foreach ($result['adjustments'] as $id => $adjustment) {
                $base = $version['snapshot']['items'][$id]['weight'];
                $cents = TrainingInput::weight($weights[$id] ?? null);
                if (($result['mode'] === 'increase' && $cents < $base) || ($result['mode'] === 'deload' && $cents >= $base)) {
                    throw new DomainException('Los pesos aprobados deben respetar el sentido del ajuste.');
                }
                if ($result['mode'] === 'return' && $cents !== $adjustment['proposed']) {
                    throw new DomainException('El retorno debe restaurar los pesos previos a la descarga.');
                }
                $loads[$id] = $cents;
                $changed = $changed || $cents !== $base;
            }
            if (!$changed && $result['mode'] !== 'return') {
                throw new DomainException('Indica al menos un peso diferente antes de aprobar el ajuste.');
            }

            return $this->applyEvaluation($evaluation, $version, $trainerId, $loads, TrainingInput::reason($note), $now, $autoReturn);
        });
    }

    public function returnDue(?array $version, DateTimeImmutable $now): bool
    {
        return ($version['snapshot']['phase'] ?? null) === 'deload'
            && isset($version['snapshot']['deloadUntil'])
            && $version['snapshot']['deloadUntil'] <= TrainingCalendar::utc($now);
    }

    public function returnPlan(int $routineId, int $trainerId, int $expectedVersion, mixed $note, DateTimeImmutable $now): int
    {
        $routine = $this->store->routine($routineId, trainerId: $trainerId);

        return $this->store->forAthlete((int)$routine['athleteId'], function () use ($routineId, $trainerId, $expectedVersion, $note, $now): int {
            $routine = $this->store->routine($routineId, trainerId: $trainerId);
            $this->store->assertOpen($routine);
            $version = $this->store->latestPlan($routineId);
            if ((int)($version['id'] ?? 0) !== $expectedVersion || !$this->returnDue($version, $now)) {
                throw new DomainException('El retorno ya no está pendiente para esta versión del plan.');
            }
            $loads = array_map(static fn(array $item): int => $item['proposed'], $this->engine->returnAdjustments($version['snapshot']));
            if (!$loads) {
                throw new DomainException('El plan carece de pesos previos para el retorno.');
            }

            return $this->applyPlan($version, $trainerId, 'return', $loads, TrainingInput::reason($note), $now);
        });
    }

    public function cancelAutoReturn(int $routineId, int $trainerId, int $expectedVersion, DateTimeImmutable $now): void
    {
        $routine = $this->store->routine($routineId, trainerId: $trainerId);
        $this->store->forAthlete((int)$routine['athleteId'], function () use ($routineId, $trainerId, $expectedVersion, $now): void {
            $routine = $this->store->routine($routineId, trainerId: $trainerId);
            $this->store->assertOpen($routine);
            $version = $this->store->latestPlan($routineId);
            $snapshot = $version['snapshot'] ?? [];
            if ((int)($version['id'] ?? 0) !== $expectedVersion || ($snapshot['phase'] ?? '') !== 'deload'
                || !$this->autoReturnAuthorized($snapshot, (int)$routine['athleteId'], $trainerId)) {
                throw new DomainException('La autorización de retorno ya cambió.');
            }
            unset($snapshot['returnAuthorizedBy'], $snapshot['returnResponsibilityVersion']);
            $at = TrainingCalendar::utc($now);
            $this->store->publish($routineId, $trainerId, $snapshot, 'Retorno automático revocado por el entrenador.', $at, $at);
        });
    }

    public function autoReturnAuthorized(array $snapshot, int $athleteId, int $trainerId): bool
    {
        return (int)($snapshot['returnAuthorizedBy'] ?? 0) === $trainerId
            && ($snapshot['returnResponsibilityVersion'] ?? null) === $this->store->responsibilityVersion($athleteId);
    }

    public function process(int $routineId, int $trainerId, DateTimeImmutable $week, DateTimeImmutable $now): array
    {
        $routine = $this->store->routine($routineId, trainerId: $trainerId);

        return $this->store->forAthlete((int)$routine['athleteId'], function () use ($routineId, $trainerId, $week, $now): array {
            $routine = $this->store->routine($routineId, trainerId: $trainerId);
            $this->store->assertOpen($routine);
            $version = $this->store->latestPlan($routineId);
            $athleteId = (int)$routine['athleteId'];
            $evaluated = $increased = $returned = false;
            $evaluation = $this->store->latestEvaluation($routineId, $week->format('Y-m-d'));
            if (!$evaluation && $this->store->planAt($routineId, TrainingCalendar::utc($week->modify('+7 days')->modify('-1 second')))) {
                $evaluation = $this->record($routine, $trainerId, $week, $now);
                $evaluated = true;
            }
            if ($evaluation && $week == TrainingCalendar::weekInput(null, $now)
                && TrainingEngine::canAutomaticallyIncrease($evaluation['result'], $version, $trainerId)
                && ($version['snapshot']['autoProgression']['responsibilityVersion'] ?? null) === $this->store->responsibilityVersion($athleteId)
                && !$this->hasPendingCorrection($athleteId) && $this->canApprove($routine, $evaluation)
                && !$this->store->one('SELECT evaluationId FROM training_attention WHERE evaluationId = ?', [(int)$evaluation['id']])) {
                $loads = array_map(static fn(array $item): int => $item['proposed'], $evaluation['result']['adjustments']);
                $this->applyEvaluation($evaluation, $version, $trainerId, $loads, 'Aumento automático autorizado en el plan.', $now, automatic: true);
                $increased = true;
            }
            if ($this->returnDue($version, $now) && $this->autoReturnAuthorized($version['snapshot'], $athleteId, $trainerId)
                && !$this->hasPendingCorrection($athleteId)) {
                $loads = array_map(static fn(array $item): int => $item['proposed'], $this->engine->returnAdjustments($version['snapshot']));
                if ($loads) {
                    $this->applyPlan($version, $trainerId, 'return', $loads, 'Retorno automático autorizado al aprobar la descarga.', $now, automatic: true);
                    $returned = true;
                }
            }

            return compact('evaluated', 'increased', 'returned');
        });
    }

    private function hasPendingCorrection(int $athleteId): bool
    {
        return $this->store->one('SELECT id FROM training_corrections WHERE athleteId = ? AND status = ? LIMIT 1', [$athleteId, 'pending']) !== null;
    }

    private function applyEvaluation(
        array $evaluation, array $version, int $trainerId, array $loads, string $note, DateTimeImmutable $now,
        bool $autoReturn = false, bool $automatic = false,
    ): int {
        $mode = $evaluation['result']['mode'];
        $returnAuthor = $mode === 'deload' && $autoReturn ? $trainerId : null;
        $id = $this->applyPlan($version, $trainerId, $mode, $loads, $note, $now, $returnAuthor, $automatic);
        $this->store->insert('training_approvals', [
            'evaluationId' => (int)$evaluation['id'], 'planVersionId' => $id, 'authorId' => $trainerId,
            'recordedAt' => TrainingCalendar::utc($now), 'note' => $note,
        ]);

        return $id;
    }

    private function applyPlan(
        array $version, int $trainerId, string $mode, array $loads, string $note, DateTimeImmutable $now,
        ?int $returnAuthor = null, bool $automatic = false,
    ): int {
        $routineId = (int)$version['routineId'];
        $snapshot = $this->engine->adjustedPlan($version['snapshot'], $mode, $loads, $now, $returnAuthor);
        if ($returnAuthor !== null) {
            $routine = $this->store->routine($routineId);
            $snapshot['returnResponsibilityVersion'] = $this->store->responsibilityVersion((int)$routine['athleteId']);
        }
        $snapshot['adjustment'] = ['mode' => $mode, 'automatic' => $automatic, 'authorizedBy' => $trainerId];
        $at = TrainingCalendar::utc($now);
        foreach ($loads as $id => $weight) {
            $this->store->db->update('routine_exercises', [
                'currentWeight' => PlanService::decimal($weight), 'projectedWeight' => PlanService::decimal($weight),
            ], ['id' => $id]);
        }
        $published = $this->store->publish($routineId, $trainerId, $snapshot, $note, $at, $at);
        $this->store->db->update('routines', ['status' => $mode === 'deload' ? 'En Descarga' : 'Activa', 'updatedAt' => $at], ['id' => $routineId]);

        return $published;
    }

    public function close(int $routineId, int $trainerId, mixed $reason, DateTimeImmutable $now): void
    {
        if (!in_array($reason, ['completed', 'fatigue', 'other'], true)) {
            throw new DomainException('Selecciona un motivo de cierre.');
        }
        $routine = $this->store->routine($routineId, trainerId: $trainerId);
        $this->store->forAthlete((int)$routine['athleteId'], function () use ($routineId, $trainerId, $reason, $now): void {
            $routine = $this->store->routine($routineId, trainerId: $trainerId);
            $this->store->assertOpen($routine);
            $final = $this->lastCompleteNormalEvaluation($routine, $trainerId, TrainingCalendar::week($now), $now);
            $this->store->db->update('routines', [
                'closeReason' => $reason, 'closedAt' => TrainingCalendar::utc($now),
                'status' => $reason === 'completed' ? 'Completada' : $routine['status'],
            ] + self::closingMetrics($reason, $final), ['id' => $routineId]);
        });
    }

    private function lastCompleteNormalEvaluation(array $routine, int $authorId, DateTimeImmutable $cutoff, DateTimeImmutable $now): ?array
    {
        $seen = [];
        $sessions = $this->store->sessions((int)$routine['athleteId'], before: TrainingCalendar::utc($cutoff), routineId: (int)$routine['id']);
        foreach (array_reverse($sessions) as $session) {
            $week = TrainingCalendar::week(TrainingCalendar::fromUtc($session['trainedAt']));
            $key = $week->format('Y-m-d');
            if ($session['isVoid'] || $session['snapshot']['phase'] !== 'normal' || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            ['result' => $result, 'evidence' => $evidence] = $this->preview($routine, $week);
            if (TrainingEngine::isCompleteNormalWeek($result)) {
                return $this->recordResult($routine, $authorId, $week, $now, $result, $evidence);
            }
        }

        return null;
    }

    private static function closingMetrics(?string $reason, ?array $final): array
    {
        $bestPractice = $reason === 'completed' && ($final['result']['success'] ?? false)
            && TrainingEngine::isCompleteNormalWeek($final['result']);

        return [
            'finalEvaluationId' => $final['id'] ?? null,
            'effectivenessScore' => $final['result']['per'] ?? null,
            'isBestPractice' => (int)$bestPractice,
        ];
    }
}
