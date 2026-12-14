<?php
declare(strict_types=1);

namespace App\Service;

use DateTimeImmutable;

final class TrainingEngine
{
    public function metrics(array $entry, array $prescription): array
    {
        $sets = array_values(array_filter($entry['sets'], static fn(array $set): bool => !$set['warmup']));
        $comparable = true;
        $credited = 0;
        foreach (array_slice($sets, 0, $prescription['sets']) as $set) {
            $comparable = $comparable && $set['weight'] === $prescription['weight'];
            $credited += min($prescription['reps'], $set['reps']);
        }
        $completed = array_filter($sets, static fn(array $set): bool => $set['reps'] > 0);
        $sameLoad = array_filter($completed, static fn(array $set): bool => $set['weight'] === $prescription['weight']);

        return [
            'comparable' => $comparable,
            'per' => $comparable ? 100 * $credited / ($prescription['sets'] * $prescription['reps']) : null,
            'reps' => array_sum(array_column($sets, 'reps')),
            'sets' => count($completed),
            'comparableReps' => array_sum(array_column($sameLoad, 'reps')),
            'comparableSets' => count($sameLoad),
            'rpe' => $entry['rpe'],
            'fatigue' => $entry['rpe'] * count($completed) * $prescription['coefficient'],
            'tonnage' => array_sum(array_map(static fn(array $set): int => $set['weight'] * $set['reps'], $sets)) / 100,
        ];
    }

    public function totals(array $sessions): array
    {
        $totals = ['sessions' => 0, 'fatigue' => 0.0, 'tonnage' => 0.0];
        foreach ($sessions as $session) {
            if ($session['isVoid']) {
                continue;
            }
            $totals['sessions']++;
            foreach ($session['entries'] as $id => $entry) {
                $metrics = $this->metrics($entry, $session['snapshot']['items'][$id]);
                $totals['fatigue'] += $metrics['fatigue'];
                $totals['tonnage'] += $metrics['tonnage'];
            }
        }

        return $totals;
    }

    public function evaluate(array $versions, array $sessions, array $otherSessions, DateTimeImmutable $week): array
    {
        $start = TrainingCalendar::utc($week);
        $end = TrainingCalendar::utc($week->modify('+7 days'));
        $scope = [];
        $templates = [];
        $startPlan = null;
        $plan = null;
        $includesDeload = false;
        foreach ($versions as $index => $version) {
            if ($version['effectiveAt'] >= $end) {
                break;
            }
            $from = max($start, $version['effectiveAt']);
            $through = min($end, $versions[$index + 1]['effectiveAt'] ?? $end);
            if ($from >= $through) {
                continue;
            }
            for ($date = TrainingCalendar::fromUtc($from)->setTime(0, 0); TrainingCalendar::utc($date) < $through; $date = $date->modify('+1 day')) {
                $scope = array_replace($scope, TrainingSchedule::itemsFor($version['snapshot']['items'], $date));
            }
            $startPlan ??= $version;
            $plan = $version;
            $includesDeload = $includesDeload || $version['snapshot']['phase'] === 'deload';
            $templates[] = ($version['snapshot']['templateCompatible'] ?? false) ? $version['snapshot']['templateId'] : null;
        }
        $load = array_fill_keys(['routine', 'other'], ['sessions' => 0, 'fatigue' => 0.0, 'tonnage' => 0.0]);
        if ($plan === null) {
            return [
                'per' => null, 'covered' => 0, 'expected' => 0, 'fatigue' => 0.0, 'ratio' => null,
                'tonnage' => 0.0, 'deficient' => false, 'success' => false, 'phase' => 'normal',
                'mode' => null, 'planId' => null, 'items' => [], 'adjustments' => [], 'alert' => false,
                'load' => $load, 'fatigueThreshold' => null,
            ];
        }

        $history = [];
        $fatigue = 0.0;
        $tonnage = 0.0;
        foreach ([...$sessions, ...$otherSessions] as $session) {
            if (!empty($session['isVoid']) || $session['trainedAt'] >= $end) {
                continue;
            }
            $inside = $session['trainedAt'] >= $start;
            $group = $session['ownRoutine'] ? 'routine' : 'other';
            if ($inside) {
                $load[$group]['sessions']++;
            }
            $snapshot = $session['snapshot'];
            foreach ($session['entries'] as $assignmentId => $entry) {
                $prescription = $snapshot['items'][$assignmentId];
                $metrics = $this->metrics($entry, $prescription);
                if ($inside) {
                    $fatigue += $metrics['fatigue'];
                    $tonnage += $metrics['tonnage'];
                    $load[$group]['fatigue'] += $metrics['fatigue'];
                    $load[$group]['tonnage'] += $metrics['tonnage'];
                }
                if (!$session['ownRoutine']) {
                    continue;
                }
                $history[$assignmentId][] = $metrics + [
                    'inside' => $inside,
                    'date' => $session['trainedAt'],
                    'phase' => $snapshot['phase'],
                    'sessionId' => $session['id'],
                    'signature' => $prescription['key'],
                    'weight' => $prescription['weight'],
                    'targetSets' => $prescription['sets'],
                    'targetReps' => $prescription['reps'],
                    'limit' => $snapshot['rules']['rpeLimit'],
                ];
            }
        }

        $snapshot = $plan['snapshot'];
        $rules = $snapshot['rules'];
        $threshold = $startPlan['snapshot']['rules']['maxFatigueThreshold'];
        $ratio = $fatigue / $threshold;
        $alert = $ratio >= 1;
        $scores = [];
        $items = [];
        $adjustments = [];
        foreach ($scope as $id => $prescription) {
            $observations = $history[$id] ?? [];
            $weekly = array_values(array_filter($observations, static fn(array $row): bool => $row['inside']));
            $valid = array_values(array_filter($weekly, static fn(array $row): bool => $row['comparable']));
            $avg = $valid === [] ? null : array_sum(array_column($valid, 'per')) / count($valid);
            if ($avg !== null) {
                $scores[] = $avg;
            }
            $active = isset($snapshot['items'][$id]);
            $latest = $active ? $snapshot['items'][$id] : $prescription;
            $trend = $active && $snapshot['phase'] === 'normal'
                ? $this->trend($observations, $latest['key'], $rules) : 'maintain';
            if ($trend === 'increase' && $alert) {
                $trend = 'fatigue';
            }
            if ($trend === 'increase') {
                $proposal = $this->adjustment($latest, 1 + $rules['incPercentage'] / 100);
                if ($proposal['proposed'] > $proposal['base']) {
                    $adjustments[$id] = $proposal;
                } else {
                    $trend = 'manual';
                }
            }
            $items[$id] = [
                'name' => $latest['name'], 'sets' => $latest['sets'], 'reps' => $latest['reps'],
                'weight' => $latest['weight'], 'per' => $avg, 'trend' => $trend,
                'diagnostic' => $avg === null || $trend !== 'stagnant' ? $avg : $avg * (1 - $rules['stagnationPenalty'] / 100),
                'fatigue' => array_sum(array_column($weekly, 'fatigue')),
            ];
        }

        $mode = $adjustments === [] ? null : 'increase';
        if ($snapshot['phase'] === 'normal' && $alert && $this->priorProgress($versions, $history, $week)) {
            foreach ($snapshot['items'] as $id => $prescription) {
                $proposal = $this->adjustment($prescription, 1 - $rules['deloadPercentage'] / 100);
                if ($proposal['proposed'] < $proposal['base']) {
                    $adjustments[$id] = $proposal;
                }
            }
            $mode = $adjustments === [] ? null : 'deload';
        } elseif ($snapshot['phase'] === 'deload' && isset($snapshot['deloadUntil']) && $snapshot['deloadUntil'] <= $end) {
            $adjustments = $this->returnAdjustments($snapshot);
            $mode = $adjustments === [] ? null : 'return';
        }

        $per = $scores === [] ? null : array_sum($scores) / count($scores);
        $complete = $per !== null && count($scores) === count($scope);

        return [
            'per' => $per, 'covered' => count($scores), 'expected' => count($scope), 'fatigue' => $fatigue,
            'ratio' => $ratio, 'tonnage' => $tonnage, 'alert' => $alert, 'phase' => $snapshot['phase'],
            'deficient' => $complete && $per < $rules['minDeficientRate'],
            'success' => $complete && $per >= $rules['minSuccessRate'] && !$alert,
            'planId' => (int)$plan['id'], 'mode' => $mode, 'adjustments' => $adjustments, 'items' => $items,
            'load' => $load, 'fatigueThreshold' => $threshold,
            'templateId' => count(array_unique($templates)) === 1 ? $templates[0] : null,
        ] + ($includesDeload && $snapshot['phase'] === 'normal' ? ['includesDeload' => true] : []);
    }

    public static function isCompleteNormalWeek(array $result): bool
    {
        return $result['phase'] === 'normal' && empty($result['includesDeload'])
            && $result['per'] !== null && $result['covered'] === $result['expected'];
    }

    public static function signals(array $result): array
    {
        $trends = array_column($result['items'], 'trend');
        $signals = [
            'deload' => $result['mode'] === 'deload' ? 'Descarga sugerida' : null,
            'fatigue' => $result['alert'] ? 'Fatiga en el umbral o por encima' : null,
            'stagnant' => in_array('stagnant', $trends, true) ? 'Estancamiento' : null,
            'deficient' => $result['deficient'] ? 'Cumplimiento por debajo del objetivo' : null,
            'partial' => $result['planId'] && ($result['per'] === null || $result['covered'] < $result['expected']) ? 'Datos comparables insuficientes' : null,
            'effort' => in_array('effort', $trends, true) ? 'Esfuerzo alto' : null,
            'manual' => in_array('manual', $trends, true) ? 'Carga para revisión manual' : null,
            'increase' => $result['mode'] === 'increase' ? 'Aumento de carga sugerido' : null,
        ];

        return array_filter($signals);
    }

    public static function canAutomaticallyIncrease(array $result, ?array $version, int $trainerId): bool
    {
        $policy = $version['snapshot']['autoProgression'] ?? [];
        if ($result['mode'] !== 'increase' || !$result['success'] || (int)($policy['trainerId'] ?? 0) !== $trainerId
            || (int)$version['id'] !== $result['planId']
            || array_intersect(array_column($result['items'], 'trend'), ['stagnant', 'effort', 'manual'])) {
            return false;
        }
        foreach ($result['adjustments'] as $item) {
            $delta = $item['proposed'] - $item['base'];
            if ($delta <= 0 || $item['proposed'] > 999999 || $delta * 10000 > $item['base'] * (int)$policy['maxBasisPoints']) {
                return false;
            }
        }

        return true;
    }

    public function returnAdjustments(array $snapshot): array
    {
        $adjustments = [];
        foreach ($snapshot['items'] as $id => $item) {
            if (isset($item['previousWeight'])) {
                $adjustments[$id] = $this->adjustment($item, 1, $item['previousWeight']);
            }
        }

        return $adjustments;
    }

    public function adjustedPlan(array $snapshot, string $mode, array $weights, DateTimeImmutable $now, ?int $returnAuthor = null): array
    {
        foreach ($weights as $id => $weight) {
            $item = $snapshot['items'][$id];
            if ($mode === 'deload') {
                $item['previousWeight'] = $item['weight'];
            } elseif ($mode === 'return') {
                unset($item['previousWeight']);
            }
            $item['weight'] = $weight;
            $item['key'] = PlanService::signature($item, $snapshot['rules']);
            $snapshot['items'][$id] = $item;
        }
        if ($mode === 'deload') {
            $snapshot['phase'] = 'deload';
            $snapshot['deloadUntil'] = TrainingCalendar::utc($now->modify('+7 days'));
            $snapshot['returnAuthorizedBy'] = $returnAuthor;
        } elseif ($mode === 'return') {
            $snapshot['phase'] = 'normal';
            unset($snapshot['deloadUntil'], $snapshot['returnAuthorizedBy'], $snapshot['returnResponsibilityVersion']);
        }

        return $snapshot;
    }

    private function trend(array $observations, string $signature, array $rules): string
    {
        $consecutive = [];
        foreach (array_reverse($observations) as $row) {
            if ($row['phase'] === 'deload') {
                continue;
            }
            if (!$row['comparable'] || $row['signature'] !== $signature) {
                break;
            }
            $consecutive[] = $row;
        }
        $newest = $consecutive[0] ?? null;
        if ($newest === null || !$newest['inside']) {
            return 'insufficient';
        }
        $qualifies = static fn(array $row): bool => $row['per'] >= 100 && $row['rpe'] <= $rules['rpeLimit'] && $row['rpe'] < 9.5;
        if (count($consecutive) >= 2 && $qualifies($newest) && $qualifies($consecutive[1])) {
            return 'increase';
        }
        $failures = $rules['plateauFailures'];
        $previous = $consecutive[$failures - 1] ?? null;
        if ($previous !== null) {
            $window = array_slice($consecutive, 0, $failures);
            $misses = array_filter($window, static fn(array $row): bool => $row['per'] < 100 && $row['rpe'] >= 9.5);
            if (count($misses) === $failures && !$this->progressAtSameLoad($previous, $newest, true)) {
                return 'stagnant';
            }
        }

        return $newest['rpe'] > $rules['rpeLimit'] || $newest['rpe'] >= 9.5 ? 'effort' : 'maintain';
    }

    private function priorProgress(array $versions, array $history, DateTimeImmutable $week): bool
    {
        $latestWeek = TrainingCalendar::utc($week->modify('-7 days'));
        $earlierWeek = TrainingCalendar::utc($week->modify('-14 days'));
        $end = TrainingCalendar::utc($week);
        foreach ($versions as $index => $version) {
            if ($version['effectiveAt'] >= $end) {
                break;
            }
            if ($version['snapshot']['phase'] === 'deload'
                && max($earlierWeek, $version['effectiveAt']) < min($end, $versions[$index + 1]['effectiveAt'] ?? $end)) {
                return false;
            }
        }
        foreach ($history as $observations) {
            $earlier = null;
            $latest = null;
            foreach ($observations as $row) {
                if ($row['phase'] !== 'normal' || $row['date'] < $earlierWeek || $row['date'] >= $end) {
                    continue;
                }
                if ($row['date'] < $latestWeek) {
                    $earlier = $row;
                } else {
                    $latest = $row;
                }
            }
            if ($earlier === null || $latest === null || !$earlier['comparable'] || !$latest['comparable']
                || $earlier['targetSets'] !== $latest['targetSets'] || $earlier['targetReps'] !== $latest['targetReps']) {
                continue;
            }
            if ($this->progressAtSameLoad($earlier, $latest, false)
                || ($latest['weight'] > $earlier['weight'] && $latest['per'] >= 100 && $latest['rpe'] <= $latest['limit'] && $latest['rpe'] < 9.5)) {
                return true;
            }
        }

        return false;
    }

    private function progressAtSameLoad(array $earlier, array $later, bool $includeEffortDrop): bool
    {
        return $earlier['weight'] === $later['weight'] && $earlier['comparableSets'] === $later['comparableSets']
            && (($later['comparableReps'] > $earlier['comparableReps'] && $later['rpe'] <= $earlier['rpe'])
                || ($includeEffortDrop && $later['comparableReps'] === $earlier['comparableReps'] && $later['rpe'] <= $earlier['rpe'] - 0.5));
    }

    private function adjustment(array $prescription, float $factor, ?int $target = null): array
    {
        return [
            'name' => $prescription['name'], 'base' => $prescription['weight'],
            'proposed' => $target ?? min(999999, (int)round($prescription['weight'] * $factor)),
        ];
    }
}
