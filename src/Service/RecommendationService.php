<?php
declare(strict_types=1);

namespace App\Service;

final class RecommendationService
{
    public function __construct(private readonly TrainingStore $store)
    {
    }

    public function ranked(int $athleteId, int $archetypeId, int $objectiveId, bool $demo): array
    {
        $templates = $this->store->all(
            'SELECT * FROM program_templates WHERE archetypeId = ? AND objectiveId = ? AND isDemo = ? AND isShared = 1 ORDER BY title, versionNo, id',
            [$archetypeId, $objectiveId, (int)$demo],
        );
        $ranking = [];
        foreach ($templates as $template) {
            $runs = $this->store->all(
                'SELECT r.athleteId, r.closeReason, e.result, p.snapshot FROM routines r '
                . 'LEFT JOIN training_evaluations e ON e.id = r.finalEvaluationId '
                . 'JOIN program_versions p ON p.id = (SELECT MAX(v.id) FROM program_versions v WHERE v.routineId = r.id) '
                . 'WHERE r.templateVersionId = ? AND r.athleteId <> ? AND r.closedAt IS NOT NULL AND r.isDemo = ?',
                [(int)$template['id'], $athleteId, (int)$demo],
            );
            $ranking[] = $template + self::score($runs);
        }
        usort($ranking, static fn(array $a, array $b): int => ($b['ieh'] ?? -1) <=> ($a['ieh'] ?? -1) ?: strcmp($a['title'], $b['title']));

        return $ranking;
    }

    public static function score(array $runs): array
    {
        $per = [];
        $perAthletes = [];
        $outcomeAthletes = [];
        $closed = 0;
        $fatigue = 0;
        foreach ($runs as $row) {
            $snapshot = TrainingStore::decode($row['snapshot']);
            if (!$snapshot['templateCompatible']) {
                continue;
            }
            $athlete = (int)$row['athleteId'];
            if (in_array($row['closeReason'], ['completed', 'fatigue', 'other'], true)) {
                $closed++;
                $outcomeAthletes[$athlete] = true;
                $fatigue += (int)($row['closeReason'] === 'fatigue');
            }
            $result = $row['result'] === null ? null : TrainingStore::decode($row['result']);
            $compatible = !array_key_exists('templateId', $result ?? []) || $result['templateId'] === ($snapshot['templateId'] ?? null);
            if ($result !== null && $compatible && $result['per'] !== null && $result['covered'] === $result['expected'] && $result['phase'] === 'normal') {
                $per[] = $result['per'];
                $perAthletes[$athlete] = true;
            }
        }
        $avg = $per === [] ? null : array_sum($per) / count($per);
        $abandonment = $closed === 0 ? null : 100 * $fatigue / $closed;
        $eligible = count($perAthletes) >= 3 && count($outcomeAthletes) >= 3;

        return [
            'ieh' => $eligible ? 0.6 * $avg + 0.4 * (100 - $abandonment) : null, 'averagePer' => $avg,
            'abandonment' => $abandonment, 'perRuns' => count($per), 'closedRuns' => $closed,
            'perAthletes' => count($perAthletes), 'outcomeAthletes' => count($outcomeAthletes),
        ];
    }
}
