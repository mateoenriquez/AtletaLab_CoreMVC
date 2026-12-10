<?php
declare(strict_types=1);

namespace App\Service;

use DateTimeImmutable;

final class CoreDemoLab
{
    public const SCENARIOS = [
        'increase' => 'Progresión autorizada', 'maintain' => 'Mantener el plan', 'fatigue' => 'Fatiga y descarga',
        'return' => 'Retorno tras el descanso', 'stagnant' => 'Estancamiento', 'partial' => 'Datos parciales',
        'correction' => 'Corrección pendiente', 'ranking' => 'Plantillas e IEH',
    ];

    public function scenario(string $key, bool $applied, DateTimeImmutable $now): array
    {
        $engine = new TrainingEngine();
        $week = TrainingCalendar::weekInput(null, $now);
        $rules = [
            'archetypeId' => 1, 'objectiveId' => 2, 'rpeLimit' => 7.5, 'maxFatigueThreshold' => 140.0,
            'plateauFailures' => 3, 'incPercentage' => 2.5, 'deloadPercentage' => 20.0, 'stagnationPenalty' => 5.0,
            'minSuccessRate' => 80.0, 'minDeficientRate' => 50.0,
        ];
        $items = [
            1 => ['exerciseId' => 1, 'name' => 'Press de banca', 'sets' => 3, 'reps' => 10, 'weight' => 4000, 'coefficient' => 1.2],
            2 => ['exerciseId' => 2, 'name' => 'Remo en polea', 'sets' => 3, 'reps' => 10, 'weight' => 3200, 'coefficient' => 1.0],
        ];
        foreach ($items as &$item) {
            $item['key'] = PlanService::signature($item, $rules);
        }
        unset($item);
        $snapshot = ['phase' => 'normal', 'items' => $items, 'rules' => $rules, 'demo' => true, 'templateId' => 1, 'templateCompatible' => true];
        $original = ['id' => 1, 'effectiveAt' => TrainingCalendar::utc($week->modify('-21 days')), 'snapshot' => $snapshot];
        $current = $original;
        $versions = [$original];
        $sessions = $other = [];
        if ($key === 'return') {
            $started = $week->modify('-1 day');
            $current = ['id' => 2, 'effectiveAt' => TrainingCalendar::utc($started),
                'snapshot' => $engine->adjustedPlan($snapshot, 'deload', [1 => 3200, 2 => 2560], $started)];
            $versions[] = $current;
        } else {
            $entries = match ($key) {
                'increase' => [[0, 10, 6.0], [3, 10, 6.0]],
                'fatigue' => [[-14, 7, 6.0], [-7, 9, 6.0], [0, 10, 7.0]],
                'stagnant' => [[-14, 8, 9.5], [-7, 8, 9.5], [0, 8, 9.5]],
                'ranking' => [[0, 4, 6.0]],
                default => [[0, 9, 6.0]],
            };
            foreach ($entries as $index => [$day, $reps, $rpe]) {
                $limited = $key === 'partial' || ($key === 'correction' && !$applied);
                $sessions[] = $this->session($index + 1, $week->modify($day . ' days'), $snapshot, $reps, $rpe, true, $limited);
            }
            if ($key === 'fatigue') {
                foreach ([1, 3, 5] as $index => $day) {
                    $other[] = $this->session(100 + $index, $week->modify('+' . $day . ' days'), $snapshot, 10, 8.5, false, false);
                }
            }
        }
        $result = $engine->evaluate($versions, $sessions, $other, $week);
        $mode = $key === 'return' ? 'return' : $result['mode'];
        $weights = $key === 'return' ? $engine->returnAdjustments($current['snapshot']) : $result['adjustments'];
        $policyVersion = $current;
        $policyVersion['snapshot']['autoProgression'] = ['trainerId' => 1, 'maxBasisPoints' => 300];
        $action = match (true) {
            $key === 'correction' => 'Aceptar corrección',
            $key === 'increase' && TrainingEngine::canAutomaticallyIncrease($result, $policyVersion, 1) => 'Ejecutar aumento autorizado',
            $key === 'fatigue' && $mode === 'deload' => 'Aprobar descarga',
            $key === 'return' && $weights !== [] => 'Restaurar pesos previos',
            default => null,
        };
        if ($applied && $weights && $action && $key !== 'correction') {
            $loads = array_map(static fn(array $item): int => $item['proposed'], $weights);
            $current['snapshot'] = $engine->adjustedPlan($current['snapshot'], $mode, $loads, $now);
            $current['id']++;
        }
        $ranking = $key === 'ranking' ? $this->ranking() : [];
        $history = array_map(static fn(array $row): array => [
            'version' => $row['id'], 'items' => array_column($row['snapshot']['items'], 'weight', 'name'),
        ], $versions);
        if ($current['id'] !== end($versions)['id']) {
            $history[] = ['version' => $current['id'], 'items' => array_column($current['snapshot']['items'], 'weight', 'name')];
        }

        return compact('week', 'result', 'action', 'weights', 'history', 'ranking');
    }

    private function session(int $id, DateTimeImmutable $date, array $snapshot, int $reps, float $rpe, bool $own, bool $limited): array
    {
        $entries = [];
        foreach ($snapshot['items'] as $itemId => $item) {
            $entries[$itemId] = ['rpe' => $rpe, 'sets' => array_fill(0, $item['sets'], [
                'weight' => $item['weight'], 'reps' => $reps, 'warmup' => false,
            ])];
            if ($limited) {
                break;
            }
        }

        return ['id' => $id, 'trainedAt' => TrainingCalendar::utc($date->setTime(15, 0)), 'snapshot' => $snapshot, 'entries' => $entries, 'ownRoutine' => $own];
    }

    private function ranking(): array
    {
        $ranking = [];
        foreach (['Torso y piernas' => [90, 85, 88, 65], 'Cuerpo completo' => [82, 84, 80], 'Empuje y tracción' => [90, 85]] as $title => $rates) {
            $runs = [];
            foreach ($rates as $i => $per) {
                $runs[] = [
                    'athleteId' => $i + 1, 'closeReason' => count($rates) === 4 && $i === 3 ? 'fatigue' : 'completed',
                    'snapshot' => TrainingStore::json(['templateCompatible' => true]),
                    'result' => TrainingStore::json(['per' => $per, 'phase' => 'normal', 'covered' => 2, 'expected' => 2]),
                ];
            }
            $ranking[] = ['title' => $title] + RecommendationService::score($runs);
        }
        usort($ranking, static fn(array $a, array $b): int => ($b['ieh'] ?? -1) <=> ($a['ieh'] ?? -1));

        return $ranking;
    }
}
