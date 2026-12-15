<?php
declare(strict_types=1);

namespace App\Service;

use DateTimeImmutable;
use DomainException;
use Cake\Http\Exception\NotFoundException;

final class AthleteIntake
{
    public function __construct(private readonly TrainingStore $store)
    {
    }

    public function profile(int $athleteId): ?array
    {
        return $this->store->one(
            'SELECT i.*, a.name AS suggestedArchetype, o.name AS objective, '
            . 'u.firstName AS reviewerFirst, u.lastName AS reviewerLast FROM athlete_intakes i '
            . 'JOIN archetypes a ON a.id = i.archetypeId JOIN objectives o ON o.id = i.objectiveId '
            . 'LEFT JOIN users u ON u.id = i.reviewedBy WHERE i.athleteId = ?', [$athleteId],
        );
    }

    public function needsPlan(int $athleteId): bool
    {
        return $this->store->one(
            'SELECT i.athleteId FROM athlete_intakes i WHERE i.athleteId = ? AND NOT EXISTS ('
            . 'SELECT 1 FROM routines r JOIN program_versions v ON v.routineId = r.id WHERE r.athleteId = i.athleteId)', [$athleteId],
        ) !== null;
    }

    public function review(int $athleteId, int $trainerId, mixed $choice, DateTimeImmutable $now): void
    {
        $this->store->forAthlete($athleteId, function () use ($athleteId, $trainerId, $choice, $now): void {
            $athlete = $this->store->athlete($athleteId, $trainerId);
            $profile = $this->profile($athleteId) ?? throw new NotFoundException('El atleta no tiene una evaluación inicial.');
            if (!$this->needsPlan($athleteId)) {
                throw new DomainException('La evaluación inicial ya quedó vinculada con el primer plan publicado.');
            }
            $archetypeId = TrainingInput::integer($choice, 1, 2147483647, 'el arquetipo');
            if (!$this->store->one('SELECT id FROM archetypes WHERE id = ?', [$archetypeId])) {
                throw new DomainException('Selecciona un arquetipo vigente.');
            }
            if ((int)$profile['reviewedBy'] === $trainerId && (int)$athlete['archetypeId'] === $archetypeId) {
                return;
            }
            $this->store->db->update('users', ['archetypeId' => $archetypeId], ['id' => $athleteId]);
            $this->store->db->update('athlete_intakes', [
                'reviewedAt' => TrainingCalendar::utc($now), 'reviewedBy' => $trainerId,
            ], ['athleteId' => $athleteId]);
        });
    }

    public function requireFirstCoach(int $athleteId, int $actorId, bool $coaching): bool
    {
        if (!$this->needsPlan($athleteId)) {
            return false;
        }
        if (!$coaching) {
            throw new DomainException('El entrenador responsable debe publicar el primer plan.');
        }
        if ((int)($this->profile($athleteId)['reviewedBy'] ?? 0) !== $actorId) {
            throw new DomainException('Revisa la evaluación inicial del atleta antes de preparar o publicar el primer plan.');
        }

        return true;
    }

    public function baseStructure(array $athlete, array $objective): array
    {
        $codes = ['SENTADILLA', 'PRESS_BANCA', 'REMO_BARRA', 'PESO_RUMANO'];
        $exercises = array_column($this->store->all(
            'SELECT id, code FROM exercises WHERE code IN (?, ?, ?, ?)', $codes,
        ), 'id', 'code');
        $archetype = $this->store->one('SELECT code FROM archetypes WHERE id = ?', [(int)$athlete['archetypeId']]);
        $sets = ($archetype['code'] ?? '') === 'INICIAL' ? 2 : 3;
        $reps = intdiv((int)$objective['targetRepMin'] + (int)$objective['targetRepMax'], 2);
        $items = [];
        foreach ($codes as $code) {
            if (isset($exercises[$code])) {
                $items[] = ['exerciseId' => (int)$exercises[$code], 'sets' => $sets, 'reps' => $reps, 'weight' => ''];
            }
        }

        return $items;
    }
}
