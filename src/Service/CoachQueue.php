<?php
declare(strict_types=1);

namespace App\Service;

use DateTimeImmutable;

final class CoachQueue
{
    public function __construct(private readonly TrainingStore $store)
    {
    }

    public function forTrainer(int $trainerId, DateTimeImmutable $now): array
    {
        $week = TrainingCalendar::weekInput(null, $now);
        $rows = $this->store->all(
            'SELECT r.id, r.title, u.firstName, u.lastName, u.id AS athleteId, p.snapshot, p.effectiveAt, '
            . 'e.id AS evaluationId, e.result, a.id AS approvalId, t.evaluationId AS reviewed '
            . 'FROM routines r JOIN users u ON u.id = r.athleteId JOIN roles rr ON rr.id = u.roleId '
            . 'JOIN trainer_responsibilities tr ON tr.athleteId = r.athleteId '
            . 'JOIN program_versions p ON p.id = (SELECT MAX(v.id) FROM program_versions v WHERE v.routineId = r.id) '
            . 'LEFT JOIN training_evaluations e ON e.id = (SELECT MAX(q.id) FROM training_evaluations q WHERE q.routineId = r.id AND q.weekStart = ?) '
            . 'LEFT JOIN training_approvals a ON a.evaluationId = e.id LEFT JOIN training_attention t ON t.evaluationId = e.id '
            . 'WHERE tr.trainerId = ? AND rr.code = ? AND r.retiredAt IS NULL AND r.closedAt IS NULL AND r.status <> ? '
            . 'ORDER BY u.lastName, u.firstName, r.id',
            [$week->format('Y-m-d'), $trainerId, 'ATHLETE', 'Completada'],
        );
        $attention = [];
        $counts = ['evaluated' => 0, 'withoutEvaluation' => 0, 'applied' => 0];
        $service = new EvaluationService($this->store);
        foreach ($rows as $row) {
            $snapshot = TrainingStore::decode($row['snapshot']);
            $result = $row['result'] !== null ? TrainingStore::decode($row['result']) : [];
            $counts['evaluated'] += (int)($result !== []);
            $counts['applied'] += (int)($row['approvalId'] !== null);
            if ($result === [] && $row['effectiveAt'] < TrainingCalendar::utc($week->modify('+7 days'))) {
                $counts['withoutEvaluation']++;
            }
            if ($service->returnDue(['snapshot' => $snapshot], $now)) {
                $attention[] = $row + ['priority' => 0, 'signals' => ['Retorno pendiente'], 'return' => true];
                continue;
            }
            if (!$result || $row['reviewed'] || ($snapshot['phase'] ?? '') === 'deload') {
                continue;
            }
            $signals = TrainingEngine::signals($result);
            if ($row['approvalId']) {
                unset($signals['deload'], $signals['increase']);
            }
            if ($signals) {
                $priority = isset($signals['deload']) || isset($signals['fatigue']) ? 1
                    : (isset($signals['deficient']) || isset($signals['stagnant']) ? 2 : 3);
                $attention[] = $row + ['priority' => $priority, 'signals' => $signals, 'return' => false];
            }
        }
        usort($attention, static fn(array $a, array $b): int => $a['priority'] <=> $b['priority']);

        return compact('attention', 'counts', 'week');
    }
}
