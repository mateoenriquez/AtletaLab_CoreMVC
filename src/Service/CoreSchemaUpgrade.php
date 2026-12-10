<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Database\Connection;
use Cake\Database\Driver\Mysql;
use RuntimeException;

final class CoreSchemaUpgrade
{
    public function run(Connection $db): void
    {
        if (!$db->getDriver() instanceof Mysql) {
            throw new RuntimeException('La actualización requiere MySQL o MariaDB.');
        }
        $database = (string)$db->execute('SELECT DATABASE() AS db')->fetch('assoc')['db'];
        $lockName = 'atletalab-core-' . substr(hash('sha256', $database), 0, 24);
        if ((int)$db->execute('SELECT GET_LOCK(?, 10) AS acquired', [$lockName])->fetch('assoc')['acquired'] !== 1) {
            throw new RuntimeException('Hay otra actualización de AtletaLab en curso.');
        }
        try {
            $this->upgrade($db);
            $this->upgradeAccounts($db);
            $this->upgradeAutomation($db);
            if ($db->execute("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'routines' AND COLUMN_NAME = 'trainerId' AND IS_NULLABLE = 'NO'")->fetch('assoc')) {
                $db->execute('ALTER TABLE routines MODIFY trainerId INT NULL');
            }
        } finally {
            $db->execute('SELECT RELEASE_LOCK(?)', [$lockName]);
        }
    }

    private function upgradeAutomation(Connection $db): void
    {
        $version = '2026-11-training-automation';
        if ($db->execute('SELECT version FROM schema_changes WHERE version = ?', [$version])->fetch('assoc')) {
            return;
        }
        if (!$db->execute(
            'SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            ['program_templates', 'isShared'],
        )->fetch('assoc')) {
            $db->execute('ALTER TABLE program_templates ADD COLUMN isShared BOOLEAN NOT NULL DEFAULT 0');
        }
        $schema = file_get_contents(CONFIG . 'schema' . DS . 'atletalab.sql');
        if (!preg_match('/CREATE TABLE IF NOT EXISTS training_attention\b[^;]+/s', $schema, $match)) {
            throw new RuntimeException('No se encontró el esquema de seguimiento de evaluaciones.');
        }
        $db->execute($match[0]);
        $db->execute(
            "UPDATE program_templates p SET p.isShared = 1 WHERE (p.isDemo = 1 AND p.code LIKE 'DEMO-%') "
            . 'OR (SELECT COUNT(*) FROM routines r WHERE r.templateVersionId = p.id) > 1 '
            . 'OR EXISTS (SELECT 1 FROM program_drafts d WHERE d.templateId = p.id)',
        );
        $db->insert('schema_changes', ['version' => $version, 'appliedAt' => TrainingCalendar::utc(TrainingCalendar::now())]);
    }

    private function upgradeAccounts(Connection $db): void
    {
        $version = '2026-11-account-email';
        if ($db->execute('SELECT version FROM schema_changes WHERE version = ?', [$version])->fetch('assoc')) {
            return;
        }
        foreach (['username' => 'VARCHAR(30) NULL', 'avatarInitial' => 'VARCHAR(8) NULL', 'credentialVersion' => 'INT NOT NULL DEFAULT 0'] as $name => $type) {
            if (!$db->execute('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', ['users', $name])->fetch('assoc')) {
                $db->execute("ALTER TABLE users ADD COLUMN `{$name}` {$type}");
            }
        }
        if (!$db->execute('SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?', ['users', 'uq_users_username'])->fetch('assoc')) {
            $db->execute('ALTER TABLE users ADD UNIQUE KEY uq_users_username (username)');
        }
        $schema = file_get_contents(CONFIG . 'schema' . DS . 'atletalab.sql');
        if (!preg_match('/-- BEGIN ACCOUNT TABLES\R(.*?)-- END ACCOUNT TABLES/s', $schema, $matches)) {
            throw new RuntimeException('No se encontró el esquema de cuenta.');
        }
        $db->execute(rtrim(trim($matches[1]), ';'));
        $db->insert('schema_changes', ['version' => $version, 'appliedAt' => TrainingCalendar::utc(TrainingCalendar::now())]);
    }

    private function upgrade(Connection $db): void
    {
        $db->execute('CREATE TABLE IF NOT EXISTS schema_changes (version VARCHAR(40) PRIMARY KEY, appliedAt DATETIME NOT NULL) ENGINE=InnoDB');
        if ($db->execute('SELECT version FROM schema_changes WHERE version = ?', ['2026-11-training-core'])->fetch('assoc')) {
            return;
        }

        $columns = [
            'archetypes' => ['plateauFailures' => 'INT NULL'],
            'objectives' => ['minDeficientRate' => 'DECIMAL(5,2) NULL'],
            'users' => ['isDemo' => 'BOOLEAN NOT NULL DEFAULT 0'],
            'routines' => [
                'templateVersionId' => 'INT NULL', 'isDemo' => 'BOOLEAN NOT NULL DEFAULT 0', 'retiredAt' => 'DATETIME NULL',
                'retiredBy' => 'INT NULL', 'retireReason' => 'VARCHAR(300) NULL', 'closedAt' => 'DATETIME NULL',
                'closeReason' => 'VARCHAR(20) NULL', 'finalEvaluationId' => 'INT NULL',
            ],
            'routine_exercises' => ['retiredAt' => 'DATETIME NULL', 'retiredBy' => 'INT NULL', 'retireReason' => 'VARCHAR(300) NULL'],
        ];
        foreach ($columns as $table => $fields) {
            foreach ($fields as $column => $type) {
                if (!$db->execute(
                    'SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
                    [$table, $column],
                )->fetch('assoc')) {
                    $db->execute("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$type}");
                }
            }
        }
        $schema = file_get_contents(CONFIG . 'schema' . DS . 'atletalab.sql');
        if (!preg_match('/-- BEGIN CORE TABLES\R(.*?)-- END CORE TABLES/s', $schema, $matches)) {
            throw new RuntimeException('No se encontró el bloque de esquema de entrenamiento.');
        }
        foreach (explode(';', $matches[1]) as $statement) {
            if (trim($statement) !== '') {
                $db->execute($statement);
            }
        }
        foreach ([
            ['routine_exercises', 'fk_routine_exercises_routine', 'routineId', 'routines'],
            ['workout_logs', 'fk_workout_logs_assignment', 'routineExerciseId', 'routine_exercises'],
            ['routines', 'fk_routines_template_version', 'templateVersionId', 'program_templates'],
            ['routines', 'fk_routines_final_evaluation', 'finalEvaluationId', 'training_evaluations'],
            ['routines', 'fk_routines_retired_by', 'retiredBy', 'users'],
            ['routine_exercises', 'fk_assignments_retired_by', 'retiredBy', 'users'],
        ] as [$table, $constraint, $column, $target]) {
            $name = in_array($table, ['routine_exercises', 'workout_logs'], true) && in_array($column, ['routineId', 'routineExerciseId'], true)
                ? $constraint . '_history' : $constraint;
            $existing = $db->execute(
                'SELECT CONSTRAINT_NAME, DELETE_RULE FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() '
                . 'AND TABLE_NAME = ? AND CONSTRAINT_NAME IN (?, ?)', [$table, $constraint, $name],
            )->fetch('assoc');
            $add = "ADD CONSTRAINT `{$name}` FOREIGN KEY (`{$column}`) REFERENCES `{$target}` (`id`)";
            if (!$existing) {
                $db->execute("ALTER TABLE `{$table}` {$add}");
            } elseif ($existing['DELETE_RULE'] === 'CASCADE') {
                $db->execute("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$constraint}`, {$add}");
            }
        }
        $db->transactional(function () use ($db): void {
            $db->execute(
                'INSERT INTO trainer_responsibilities (athleteId, trainerId) '
                . 'SELECT r.athleteId, MIN(r.trainerId) FROM routines r JOIN users t ON t.id = r.trainerId JOIN roles tr ON tr.id = t.roleId '
                . 'JOIN users a ON a.id = r.athleteId JOIN roles ar ON ar.id = a.roleId '
                . 'LEFT JOIN trainer_responsibilities current_assignment ON current_assignment.athleteId = r.athleteId '
                . 'WHERE r.status <> ? AND r.retiredAt IS NULL AND r.closedAt IS NULL AND tr.code = ? AND ar.code = ? '
                . 'AND current_assignment.athleteId IS NULL GROUP BY r.athleteId HAVING COUNT(DISTINCT r.trainerId) = 1',
                ['Completada', 'TRAINER', 'ATHLETE'],
            );
            $db->insert('schema_changes', ['version' => '2026-11-training-core', 'appliedAt' => TrainingCalendar::utc(TrainingCalendar::now())]);
        });
    }
}
