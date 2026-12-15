<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Database\Connection;
use Cake\Database\Driver\Mysql;
use RuntimeException;

final class CoreSchemaUpgrade
{
    public function run(Connection $db): int
    {
        if (!$db->getDriver() instanceof Mysql) {
            throw new RuntimeException('La actualización requiere MySQL o MariaDB.');
        }
        $store = new TrainingStore($db);

        return $store->withMaintenanceLock(function () use ($db, $store): int {
            $this->upgrade($db);
            $this->upgradeAccounts($db);
            $this->upgradeAvatarPhoto($db);
            $this->upgradeAthleteRegistration($db);
            $this->upgradeAutomation($db);
            if ($db->execute("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'routines' AND COLUMN_NAME = 'trainerId' AND IS_NULLABLE = 'NO'")->fetch('assoc')) {
                $db->execute('ALTER TABLE routines MODIFY trainerId INT NULL');
            }
            $this->upgradeQueryIndexes($db);
            $this->labelSeedData($db);

            return (new ExerciseCatalog($store))->import();
        });
    }

    private function upgradeQueryIndexes(Connection $db): void
    {
        $version = '2026-12-training-query-indexes';
        if ($db->execute('SELECT version FROM schema_changes WHERE version = ?', [$version])->fetch('assoc')) {
            return;
        }
        foreach ([
            ['program_versions', 'idx_program_versions_effective', 'routineId, effectiveAt, versionNo'],
            ['training_sessions', 'idx_training_sessions_athlete_date', 'athleteId, trainedAt, id'],
            ['training_corrections', 'idx_training_corrections_athlete_status', 'athleteId, status'],
        ] as [$table, $index, $columns]) {
            if (!$db->execute(
                'SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?',
                [$table, $index],
            )->fetch('assoc')) {
                $db->execute("CREATE INDEX `{$index}` ON `{$table}` ({$columns})");
            }
        }
        $db->insert('schema_changes', ['version' => $version, 'appliedAt' => TrainingCalendar::utc(TrainingCalendar::now())]);
    }

    private function labelSeedData(Connection $db): void
    {
        $version = '2026-12-seed-provenance';
        if ($db->execute('SELECT version FROM schema_changes WHERE version = ?', [$version])->fetch('assoc')) {
            return;
        }
        $db->transactional(function () use ($db, $version): void {
            foreach ([
                ['valeria', 'Valeria', 'Torres', '1992-08-10', 'TRAINER', null],
                ['andres', 'Andrés', 'Vega', '1988-03-22', 'TRAINER', null],
                ['lucia', 'Lucía', 'Mendoza', '2001-04-18', 'ATHLETE', 'RUT_INICIAL_A'],
                ['mateo', 'Mateo', 'Salazar', '1998-11-06', 'ATHLETE', 'RUT_DESCARGA_B'],
                ['camila', 'Camila', 'Ríos', '1996-02-29', 'ATHLETE', 'RUT_HISTORICA_C'],
                ['daniel', 'Daniel', 'Paredes', '2002-07-12', 'ATHLETE', 'RUT_REVISION_D'],
            ] as [$alias, $firstName, $lastName, $birthDate, $role, $routine]) {
                $user = $db->execute(
                    'SELECT u.id FROM users u JOIN roles r ON r.id = u.roleId '
                    . 'WHERE u.email = ? AND u.firstName = ? AND u.lastName = ? AND u.birthDate = ? AND r.code = ?',
                    [$alias . '@atletalab.test', $firstName, $lastName, $birthDate, $role],
                )->fetch('assoc');
                if (!$user) {
                    continue;
                }
                if ($routine !== null) {
                    $db->execute(
                        'UPDATE routines r SET r.isDemo = 1, r.updatedAt = r.updatedAt '
                        . 'WHERE r.code = ? AND r.athleteId = ? AND r.isDemo = 0 '
                        . 'AND NOT EXISTS (SELECT 1 FROM program_versions p WHERE p.routineId = r.id)',
                        [$routine, $user['id']],
                    );
                }
                $db->execute(
                    'UPDATE users u SET u.isDemo = 1, u.updatedAt = u.updatedAt '
                    . 'WHERE u.id = ? AND u.isDemo = 0 '
                    . 'AND NOT EXISTS (SELECT 1 FROM routines r WHERE r.athleteId = u.id AND r.isDemo = 0)',
                    [$user['id']],
                );
            }
            $db->insert('schema_changes', ['version' => $version, 'appliedAt' => TrainingCalendar::utc(TrainingCalendar::now())]);
        });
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

    private function upgradeAvatarPhoto(Connection $db): void
    {
        $version = '2026-12-account-avatar-photo';
        if ($db->execute('SELECT version FROM schema_changes WHERE version = ?', [$version])->fetch('assoc')) {
            return;
        }
        if (!$db->execute(
            'SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            ['users', 'avatarPhotoVersion'],
        )->fetch('assoc')) {
            $db->execute('ALTER TABLE users ADD COLUMN avatarPhotoVersion CHAR(32) NULL');
        }
        $schema = file_get_contents(CONFIG . 'schema' . DS . 'atletalab.sql');
        if (!preg_match('/-- BEGIN AVATAR TABLE\R(.*?)-- END AVATAR TABLE/s', $schema, $matches)) {
            throw new RuntimeException('No se encontró el esquema de fotos de perfil.');
        }
        $db->execute(rtrim(trim($matches[1]), ';'));
        $db->insert('schema_changes', ['version' => $version, 'appliedAt' => TrainingCalendar::utc(TrainingCalendar::now())]);
    }

    private function upgradeAthleteRegistration(Connection $db): void
    {
        $version = '2026-12-athlete-registration';
        if ($db->execute('SELECT version FROM schema_changes WHERE version = ?', [$version])->fetch('assoc')) {
            return;
        }

        $schema = file_get_contents(CONFIG . 'schema' . DS . 'atletalab.sql');
        if (!preg_match('/-- BEGIN ATHLETE REGISTRATION\R(.*?)-- END ATHLETE REGISTRATION/s', $schema, $match)) {
            throw new RuntimeException('No se encontró el esquema de registro de atletas.');
        }
        foreach (explode(';', $match[1]) as $statement) {
            if (trim($statement) !== '') {
                $db->execute($statement);
            }
        }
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
                $existingName = $existing['CONSTRAINT_NAME'];
                $db->execute("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$existingName}`, {$add}");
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
