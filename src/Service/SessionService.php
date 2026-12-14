<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Http\Exception\NotFoundException;
use DateTimeImmutable;
use DomainException;

final class SessionService
{
    public function __construct(private readonly TrainingStore $store)
    {
    }

    public function get(int $athleteId, int $sessionId): array
    {
        $session = $this->store->sessions($athleteId, $sessionId)[0] ?? null;
        if ($session === null) {
            throw new NotFoundException('No se encontró la sesión.');
        }

        return $session;
    }

    public function capture(int $athleteId, int $routineId, array $post, DateTimeImmutable $now): string
    {
        $key = TrainingInput::key($post['key'] ?? null);
        $trained = TrainingCalendar::sessionInput($post['trainedAt'] ?? null, $now);

        return $this->store->forAthlete($athleteId, function () use ($athleteId, $routineId, $post, $now, $trained, $key): string {
            $routine = $this->store->routine($routineId, $athleteId);
            if ($duplicate = $this->existingRequest($athleteId, $key)) {
                return $duplicate;
            }
            $planned = $this->planFor($routine, $trained);
            $entries = TrainingInput::entries($post['entries'] ?? null, $planned['snapshot']);
            if ($trained < TrainingCalendar::week($now)) {
                $this->request($athleteId, $routineId, null, $planned['id'], $trained, $now, $key, 'late', $post['reason'] ?? null, $entries);

                return 'pending';
            }
            $this->store->assertOpen($routine);
            $this->create($athleteId, $routineId, (int)$planned['id'], $trained, $now, $key, $entries);

            return 'saved';
        });
    }

    public function planFor(array $routine, DateTimeImmutable $trained): array
    {
        $trainedUtc = TrainingCalendar::utc($trained);
        if (($routine['retiredAt'] !== null && $routine['retiredAt'] <= $trainedUtc)
            || ($routine['closedAt'] !== null && $routine['closedAt'] <= $trainedUtc)
            || ($routine['status'] === 'Completada' && $routine['closedAt'] === null)) {
            throw new DomainException('Esta rutina ya estaba cerrada o retirada para esa fecha.');
        }
        $plan = $this->store->planAt((int)$routine['id'], $trainedUtc);
        if (!$plan || $plan['snapshot']['items'] === []) {
            throw new DomainException('La rutina no tenía un plan publicado para esa fecha.');
        }
        $plan['snapshot']['items'] = TrainingSchedule::itemsFor($plan['snapshot']['items'], $trained);
        if (!$plan['snapshot']['items']) {
            throw new DomainException('Día de descanso. Elige una fecha en la que esta rutina tenga entrenamiento.');
        }

        return $plan;
    }

    public function correct(int $athleteId, int $sessionId, array $post, DateTimeImmutable $now): string
    {
        return $this->store->forAthlete($athleteId, function () use ($athleteId, $sessionId, $post, $now): string {
            $session = $this->get($athleteId, $sessionId);
            $key = TrainingInput::key($post['key'] ?? null);
            $existing = $this->existingRequest($athleteId, $key);
            if ($existing !== null) {
                return $existing;
            }
            $expected = TrainingInput::integer($post['revisionId'] ?? null, 1, 2147483647, 'la revisión');
            if ($expected !== (int)$session['revisionId'] || (bool)$session['isVoid']) {
                throw new DomainException('Esta sesión cambió o ya fue anulada. Consulta la versión vigente.');
            }
            $void = ($post['kind'] ?? '') === 'void';
            $trained = TrainingCalendar::fromUtc($session['trainedAt']);
            $snapshot = $session['snapshot'];
            $snapshot['items'] = TrainingSchedule::itemsFor($snapshot['items'], $trained);
            $entries = $void ? [] : TrainingInput::entries($post['entries'] ?? null, $snapshot);
            $reason = TrainingInput::reason($post['reason'] ?? null);
            if ($trained < TrainingCalendar::week($now)) {
                $this->request($athleteId, (int)$session['routineId'], $session, (int)$session['planVersionId'], $trained, $now, $key, $void ? 'void' : 'edit', $reason, $entries);

                return 'pending';
            }
            $this->revision($sessionId, (int)$session['versionNo'] + 1, (int)$session['planVersionId'], $athleteId, $now, $reason, $entries, $void);
            $this->store->insert('training_corrections', [
                'routineId' => (int)$session['routineId'], 'athleteId' => $athleteId, 'sessionId' => $sessionId,
                'baseRevisionId' => $expected, 'planVersionId' => (int)$session['planVersionId'], 'trainedAt' => $session['trainedAt'],
                'requestedAt' => TrainingCalendar::utc($now), 'requestKey' => $key, 'kind' => $void ? 'void' : 'edit',
                'reason' => $reason, 'entries' => TrainingStore::json($entries), 'status' => 'applied', 'resolvedAt' => TrainingCalendar::utc($now),
            ]);

            return 'saved';
        });
    }

    public function review(int $requestId, int $trainerId, bool $accept, DateTimeImmutable $now): string
    {
        $request = $this->store->one('SELECT * FROM training_corrections WHERE id = ?', [$requestId]);
        if (!$request) {
            throw new NotFoundException('No se encontró la solicitud.');
        }
        $athleteId = (int)$request['athleteId'];

        return $this->store->forAthlete($athleteId, function () use ($athleteId, $requestId, $trainerId, $accept, $now): string {
            $this->store->athlete($athleteId, $trainerId);
            $request = $this->store->one('SELECT * FROM training_corrections WHERE id = ?', [$requestId]);
            if ($request['status'] !== 'pending') {
                return $request['status'];
            }
            $status = $accept ? 'applied' : 'rejected';
            $trained = TrainingCalendar::fromUtc($request['trainedAt']);
            $sessionId = $request['sessionId'];
            if ($accept) {
                $entries = TrainingStore::decode($request['entries']);
                if ($request['kind'] === 'late') {
                    $sessionId = $this->create($athleteId, (int)$request['routineId'], (int)$request['planVersionId'], $trained, $now, $request['requestKey'], $entries);
                } else {
                    $session = $this->get($athleteId, (int)$sessionId);
                    if ((int)$session['revisionId'] !== (int)$request['baseRevisionId'] || (bool)$session['isVoid']) {
                        $status = 'obsolete';
                    } else {
                        $this->revision((int)$sessionId, (int)$session['versionNo'] + 1, (int)$request['planVersionId'], $athleteId, $now, $request['reason'], $entries, $request['kind'] === 'void');
                    }
                }
            }
            $this->store->db->update('training_corrections', [
                'status' => $status, 'reviewedBy' => $trainerId, 'resolvedAt' => TrainingCalendar::utc($now), 'sessionId' => $sessionId,
            ], ['id' => $requestId]);
            if ($status === 'applied') {
                (new EvaluationService($this->store))->recalculate($athleteId, (int)$request['routineId'], $trainerId, $trained, $now);
            }

            return $status;
        });
    }

    private function existingRequest(int $athleteId, string $key): ?string
    {
        $row = $this->store->one('SELECT athleteId, status FROM training_corrections WHERE requestKey = ?', [$key]);
        if ($row) {
            if ((int)$row['athleteId'] !== $athleteId) {
                throw new DomainException('Vuelve a abrir el formulario e intenta de nuevo.');
            }

            return $row['status'] === 'applied' ? 'saved' : $row['status'];
        }
        $row = $this->store->one('SELECT athleteId FROM training_sessions WHERE submissionKey = ?', [$key]);
        if ($row && (int)$row['athleteId'] !== $athleteId) {
            throw new DomainException('Vuelve a abrir el formulario e intenta de nuevo.');
        }

        return $row ? 'saved' : null;
    }

    private function request(int $athleteId, int $routineId, ?array $session, int $planVersionId, DateTimeImmutable $trained, DateTimeImmutable $now, string $key, string $kind, mixed $reason, array $entries): void
    {
        $this->store->insert('training_corrections', [
            'routineId' => $routineId, 'athleteId' => $athleteId, 'sessionId' => $session['id'] ?? null,
            'baseRevisionId' => $session['revisionId'] ?? null, 'planVersionId' => $planVersionId,
            'trainedAt' => TrainingCalendar::utc($trained), 'requestedAt' => TrainingCalendar::utc($now),
            'requestKey' => $key, 'kind' => $kind, 'reason' => TrainingInput::reason($reason), 'entries' => TrainingStore::json($entries),
        ]);
    }

    private function create(int $athleteId, int $routineId, int $planVersionId, DateTimeImmutable $trained, DateTimeImmutable $now, string $key, array $entries): int
    {
        $id = $this->store->insert('training_sessions', [
            'routineId' => $routineId, 'athleteId' => $athleteId, 'trainedAt' => TrainingCalendar::utc($trained),
            'recordedAt' => TrainingCalendar::utc($now), 'submissionKey' => $key,
        ]);
        $this->revision($id, 1, $planVersionId, $athleteId, $now, 'Registro inicial', $entries, false);

        return $id;
    }

    private function revision(int $sessionId, int $versionNo, int $planVersionId, int $authorId, DateTimeImmutable $now, string $reason, array $entries, bool $isVoid): void
    {
        $this->store->insert('training_revisions', [
            'sessionId' => $sessionId, 'versionNo' => $versionNo, 'planVersionId' => $planVersionId, 'authorId' => $authorId,
            'recordedAt' => TrainingCalendar::utc($now), 'reason' => $reason, 'isVoid' => $isVoid, 'entries' => TrainingStore::json($entries),
        ]);
    }
}
