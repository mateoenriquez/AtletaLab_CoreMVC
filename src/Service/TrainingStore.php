<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Database\Connection;
use Cake\Database\Driver\Mysql;
use Cake\Datasource\ConnectionManager;
use Cake\Http\Exception\NotFoundException;
use Closure;
use DateTimeImmutable;
use DomainException;

final class TrainingStore
{
    public readonly Connection $db;

    public function __construct(?Connection $db = null)
    {
        $this->db = $db ?? ConnectionManager::get('default');
    }

    public function all(string $sql, array $params = []): array
    {
        return $this->db->execute($sql, $params)->fetchAll('assoc');
    }

    public function one(string $sql, array $params = []): ?array
    {
        return $this->db->execute($sql, $params)->fetch('assoc') ?: null;
    }

    public function insert(string $table, array $data): int
    {
        $data = array_map(static fn(mixed $value): mixed => is_bool($value) ? (int)$value : $value, $data);
        return (int)$this->db->insert($table, $data)->lastInsertId($table, 'id');
    }

    public function forAthlete(int $athleteId, Closure $work): mixed
    {
        return $this->db->transactional(function () use ($athleteId, $work): mixed {
            $lock = $this->db->getDriver() instanceof Mysql ? ' FOR UPDATE' : '';
            if (!$this->one('SELECT id FROM users WHERE id = ?' . $lock, [$athleteId])) {
                throw new NotFoundException('No se encontró el atleta.');
            }

            return $work();
        });
    }

    public function withMaintenanceLock(Closure $work): mixed
    {
        $database = (string)$this->one('SELECT DATABASE() AS db')['db'];
        $name = 'atletalab-core-' . substr(hash('sha256', $database), 0, 24);
        if ((int)$this->one('SELECT GET_LOCK(?, 10) AS acquired', [$name])['acquired'] !== 1) {
            throw new \RuntimeException('Hay otro mantenimiento de AtletaLab en curso.');
        }
        try {
            return $work();
        } finally {
            $this->one('SELECT RELEASE_LOCK(?)', [$name]);
        }
    }

    public function athlete(int $id, ?int $trainerId = null): array
    {
        $row = $this->one(
            'SELECT u.id, u.firstName, u.lastName, u.archetypeId, u.isDemo, a.name AS archetype, tr.trainerId '
            . 'FROM users u JOIN roles r ON r.id = u.roleId LEFT JOIN archetypes a ON a.id = u.archetypeId '
            . 'LEFT JOIN trainer_responsibilities tr ON tr.athleteId = u.id WHERE u.id = ? AND r.code = ?',
            [$id, 'ATHLETE'],
        );
        if (!$row || ($trainerId !== null && (int)$row['trainerId'] !== $trainerId)) {
            throw new NotFoundException('No se encontró el atleta.');
        }

        return $row;
    }

    public function athletes(int $trainerId): array
    {
        return $this->all(
            'SELECT u.id, u.firstName, u.lastName, u.isDemo, a.name AS archetype FROM trainer_responsibilities tr '
            . 'JOIN users u ON u.id = tr.athleteId JOIN roles r ON r.id = u.roleId LEFT JOIN archetypes a ON a.id = u.archetypeId '
            . 'WHERE tr.trainerId = ? AND r.code = ? ORDER BY u.lastName, u.firstName, u.id',
            [$trainerId, 'ATHLETE'],
        );
    }

    public function routine(int $id, ?int $athleteId = null, ?int $trainerId = null): array
    {
        $row = $this->one('SELECT * FROM routines WHERE id = ?', [$id]);
        if (!$row || ($athleteId !== null && (int)$row['athleteId'] !== $athleteId)) {
            throw new NotFoundException('No se encontró la rutina.');
        }
        if ($trainerId !== null) {
            $this->athlete((int)$row['athleteId'], $trainerId);
        }

        return $row;
    }

    public function routines(int $athleteId, bool $activeOnly = false): array
    {
        $active = $activeOnly ? ' AND r.retiredAt IS NULL AND r.closedAt IS NULL AND r.status <> \'Completada\'' : '';

        return $this->all(
            'SELECT r.*, o.name AS objective FROM routines r JOIN objectives o ON o.id = r.objectiveId '
            . 'WHERE r.athleteId = ?' . $active . ' ORDER BY r.retiredAt IS NOT NULL, r.updatedAt DESC, r.id DESC',
            [$athleteId],
        );
    }

    public function assertOpen(array $routine): void
    {
        if ($routine['retiredAt'] !== null || $routine['closedAt'] !== null || $routine['status'] === 'Completada') {
            throw new DomainException('Esta rutina ya no admite cambios ni sesiones nuevas.');
        }
    }

    public function assignTrainer(int $athleteId, int $trainerId, int $adminId, string $reason, DateTimeImmutable $now): void
    {
        $this->forAthlete($athleteId, function () use ($athleteId, $trainerId, $adminId, $reason, $now): void {
            $athlete = $this->athlete($athleteId);
            if (!$this->one('SELECT u.id FROM users u JOIN roles r ON r.id = u.roleId WHERE u.id = ? AND r.code = ?', [$trainerId, 'TRAINER'])) {
                throw new DomainException('Selecciona una cuenta con rol Entrenador.');
            }
            if ((int)$athlete['trainerId'] === $trainerId) {
                return;
            }
            if ($athlete['trainerId'] === null) {
                $this->db->insert('trainer_responsibilities', compact('athleteId', 'trainerId'));
            } else {
                $this->db->update('trainer_responsibilities', ['trainerId' => $trainerId], ['athleteId' => $athleteId]);
            }
            $this->insert('responsibility_events', [
                'athleteId' => $athleteId, 'trainerId' => $trainerId, 'authorId' => $adminId,
                'reason' => $reason, 'recordedAt' => TrainingCalendar::utc($now),
            ]);
        });
    }

    public function versions(int $routineId): array
    {
        return array_map(self::planRow(...), $this->all(
            'SELECT * FROM program_versions WHERE routineId = ? ORDER BY effectiveAt, versionNo', [$routineId],
        ));
    }

    public function responsibilityVersion(int $athleteId): int
    {
        return (int)$this->one('SELECT MAX(id) AS version FROM responsibility_events WHERE athleteId = ?', [$athleteId])['version'];
    }

    public function planAt(int $routineId, string $at): ?array
    {
        $row = $this->one(
            'SELECT * FROM program_versions WHERE routineId = ? AND effectiveAt <= ? ORDER BY effectiveAt DESC, versionNo DESC LIMIT 1',
            [$routineId, $at],
        );

        return $row ? self::planRow($row) : null;
    }

    public function latestPlan(int $routineId): ?array
    {
        $row = $this->one('SELECT * FROM program_versions WHERE routineId = ? ORDER BY versionNo DESC LIMIT 1', [$routineId]);

        return $row ? self::planRow($row) : null;
    }

    public function latestPlans(array $routineIds): array
    {
        if ($routineIds === []) {
            return [];
        }
        $placeholders = implode(', ', array_fill(0, count($routineIds), '?'));
        $rows = $this->all(
            'SELECT p.* FROM program_versions p WHERE p.routineId IN (' . $placeholders . ') '
            . 'AND p.versionNo = (SELECT MAX(v.versionNo) FROM program_versions v WHERE v.routineId = p.routineId)',
            $routineIds,
        );
        $plans = [];
        foreach ($rows as $row) {
            $plans[(int)$row['routineId']] = self::planRow($row);
        }

        return $plans;
    }

    public function publish(int $routineId, int $authorId, array $snapshot, string $reason, string $effective, string $recorded): int
    {
        $previous = $this->latestPlan($routineId);
        if ($previous && $effective < $previous['effectiveAt']) {
            throw new DomainException('La fecha del plan debe respetar las versiones registradas.');
        }

        return $this->insert('program_versions', [
            'routineId' => $routineId, 'authorId' => $authorId, 'versionNo' => (int)($previous['versionNo'] ?? 0) + 1,
            'snapshot' => self::json($snapshot), 'reason' => $reason, 'effectiveAt' => $effective, 'recordedAt' => $recorded,
        ]);
    }

    public function sessions(
        int $athleteId,
        ?int $sessionId = null,
        ?string $before = null,
        ?string $after = null,
        ?int $routineId = null,
        ?int $includeEarlierRoutineId = null,
    ): array {
        $sql = 'SELECT s.*, r.title, v.id AS revisionId, v.versionNo, v.planVersionId, v.reason, v.isVoid, v.entries, p.snapshot '
            . 'FROM training_sessions s JOIN routines r ON r.id = s.routineId JOIN training_revisions v ON v.sessionId = s.id '
            . 'JOIN program_versions p ON p.id = v.planVersionId WHERE s.athleteId = ? '
            . 'AND v.versionNo = (SELECT MAX(prev.versionNo) FROM training_revisions prev WHERE prev.sessionId = s.id)';
        $params = [$athleteId];
        foreach (['s.id = ?' => $sessionId, 's.trainedAt < ?' => $before, 's.routineId = ?' => $routineId] as $condition => $value) {
            if ($value !== null) {
                $sql .= ' AND ' . $condition;
                $params[] = $value;
            }
        }
        if ($after !== null) {
            $sql .= $includeEarlierRoutineId === null ? ' AND s.trainedAt >= ?' : ' AND (s.trainedAt >= ? OR s.routineId = ?)';
            $params[] = $after;
            if ($includeEarlierRoutineId !== null) {
                $params[] = $includeEarlierRoutineId;
            }
        }

        return array_map(static function (array $row): array {
            $row['snapshot'] = self::decode($row['snapshot']);
            $row['entries'] = self::decode($row['entries']);

            return $row;
        }, $this->all($sql . ' ORDER BY s.trainedAt, s.id', $params));
    }

    public function legacyLogs(int $athleteId): array
    {
        return $this->all(
            'SELECT l.*, e.id AS exerciseId, e.name AS exercise, r.title FROM workout_logs l JOIN routine_exercises a ON a.id = l.routineExerciseId '
            . 'JOIN exercises e ON e.id = a.exerciseId JOIN routines r ON r.id = a.routineId WHERE r.athleteId = ? ORDER BY l.loggedAt DESC, l.id DESC',
            [$athleteId],
        );
    }

    public function latestEvaluation(int $routineId, string $week): ?array
    {
        $row = $this->one('SELECT * FROM training_evaluations WHERE routineId = ? AND weekStart = ? ORDER BY versionNo DESC LIMIT 1', [$routineId, $week]);

        return $row ? self::evaluationRow($row) : null;
    }

    public static function planRow(array $row): array
    {
        $row['snapshot'] = self::decode($row['snapshot']);

        return $row;
    }

    public static function evaluationRow(array $row): array
    {
        $row['result'] = self::decode($row['result']);

        return $row;
    }

    public static function json(array $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
    }

    public static function decode(string $value): array
    {
        return json_decode($value, true, flags: JSON_THROW_ON_ERROR);
    }
}
