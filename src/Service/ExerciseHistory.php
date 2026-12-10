<?php
declare(strict_types=1);

namespace App\Service;

use DateTimeImmutable;

final class ExerciseHistory
{
    public function __construct(private readonly TrainingStore $store)
    {
    }

    public function forAthlete(int $athleteId, int $exerciseId, ?DateTimeImmutable $since): array
    {
        $this->store->athlete($athleteId);
        $sessions = $this->store->sessions($athleteId, after: $since ? TrainingCalendar::utc($since) : null);
        $history = [];
        foreach ($sessions as $session) {
            if ((bool)$session['isVoid']) {
                continue;
            }
            $series = [];
            $rpe = [];
            foreach ($session['entries'] as $assignmentId => $entry) {
                $item = $session['snapshot']['items'][$assignmentId] ?? null;
                if ($item && (int)$item['exerciseId'] === $exerciseId) {
                    array_push($series, ...$entry['sets']);
                    $rpe[] = $entry['rpe'];
                }
            }
            if ($rpe === []) {
                continue;
            }
            $working = array_filter($series, static fn(array $set): bool => !$set['warmup'] && $set['reps'] > 0);
            $weight = $working ? max(array_column($working, 'weight')) / 100 : null;
            $volume = array_sum(array_map(static fn(array $set): int => $set['weight'] * $set['reps'], $working)) / 100;
            $history[] = [
                'id' => (int)$session['id'], 'title' => $session['title'], 'date' => TrainingCalendar::fromUtc($session['trainedAt']),
                'sets' => $series, 'maxWeight' => $weight, 'volume' => $volume,
                'repetitions' => array_sum(array_column($working, 'reps')), 'rpe' => array_sum($rpe) / count($rpe),
            ];
        }
        $legacy = array_values(array_filter($this->store->legacyLogs($athleteId), static fn(array $row): bool =>
            (int)$row['exerciseId'] === $exerciseId && (!$since || TrainingCalendar::fromUtc($row['loggedAt']) >= $since),
        ));

        return ['history' => $history, 'legacy' => $legacy];
    }
}
