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
        if ($templates === []) {
            return [];
        }
        $runs = $this->store->all(
            'SELECT r.templateVersionId, r.athleteId, r.closeReason, e.result, p.snapshot FROM routines r '
            . 'JOIN program_templates t ON t.id = r.templateVersionId '
            . 'LEFT JOIN training_evaluations e ON e.id = r.finalEvaluationId '
            . 'JOIN program_versions p ON p.id = (SELECT v.id FROM program_versions v WHERE v.routineId = r.id '
            . 'ORDER BY v.versionNo DESC LIMIT 1) '
            . 'WHERE t.archetypeId = ? AND t.objectiveId = ? AND t.isDemo = ? AND t.isShared = 1 '
            . 'AND r.athleteId <> ? AND r.closedAt IS NOT NULL AND r.isDemo = ?',
            [$archetypeId, $objectiveId, (int)$demo, $athleteId, (int)$demo],
        );
        $byTemplate = [];
        foreach ($runs as $run) {
            $byTemplate[$run['templateVersionId']][] = $run;
        }
        $ranking = [];
        foreach ($templates as $template) {
            $ranking[] = $template + self::score($byTemplate[$template['id']] ?? []);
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
            if (empty($snapshot['templateCompatible'])) {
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
            if ($result !== null && $compatible && TrainingEngine::isCompleteNormalWeek($result)) {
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
