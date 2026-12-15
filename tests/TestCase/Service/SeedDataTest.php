<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Service\EvaluationService;
use App\Service\RecommendationService;
use App\Service\TrainingCalendar;
use App\Service\TrainingDemo;
use App\Service\TrainingStore;
use App\Service\WeeklyDemo;
use App\Test\Support\TestDatabase;
use DateTimeImmutable;
use DomainException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class SeedDataTest extends TestCase
{
    protected function setUp(): void
    {
        TestDatabase::reset();
    }

    public function testInitialAccountsRequireActivationAndOnlyAdminIsOperational(): void
    {
        $store = new TrainingStore();
        $users = $store->all('SELECT id, isDemo, password FROM users ORDER BY id');
        self::assertSame([0, 1, 1, 1, 1, 1, 1], array_column($users, 'isDemo'));
        self::assertSame(array_fill(0, 7, '*'), array_column($users, 'password'));
        self::assertSame([1, 1, 1, 1], array_column($store->all('SELECT isDemo FROM routines ORDER BY id'), 'isDemo'));
    }

    public function testWeeklySeedLeavesReusedIdentityAndLegacyRoutineUntouched(): void
    {
        $store = new TrainingStore();
        $store->db->update('users', ['isDemo' => 0], ['id' => 4]);
        $now = new DateTimeImmutable('2026-12-12T12:00:00', TrainingCalendar::local());
        $demo = new WeeklyDemo($store);

        self::assertSame(['MATEO', 'CAMILA', 'DANIEL'], array_keys($demo->seed($now, true)));
        self::assertSame([], $demo->seed($now, true));
        self::assertSame(0, $store->one('SELECT isDemo FROM users WHERE id = ?', [4])['isDemo']);
        self::assertNull($store->routine(1)['retiredAt']);
        self::assertNull($store->one('SELECT id FROM routines WHERE code = ?', ['SEM-LUCIA']));
    }

    public function testFailedWeeklyPlanRollsBackItsSyntheticTrainerAssignment(): void
    {
        $store = new TrainingStore();
        $store->db->delete('trainer_responsibilities', ['athleteId' => 5]);
        $store->db->update('objectives', ['code' => 'TEST_OBJECTIVE'], ['id' => 2]);
        $now = new DateTimeImmutable('2026-12-12T12:00:00', TrainingCalendar::local());

        $this->expectException(DomainException::class);
        try {
            (new WeeklyDemo($store))->seed($now, true);
        } finally {
            self::assertNull($store->athlete(5)['trainerId']);
            self::assertNull($store->one('SELECT id FROM responsibility_events WHERE athleteId = ?', [5]));
            self::assertNull($store->one('SELECT id FROM routines WHERE code = ?', ['SEM-MATEO']));
        }
    }

    public function testFeedbackDemoLearnsFromThirdTrainerClosureAndKeepsOriginalData(): void
    {
        $store = new TrainingStore();
        $store->db->update('users', ['isDemo' => 0], ['id' => 4]);
        $store->db->update('routines', ['isDemo' => 0], ['id' => 1]);
        $originalUsers = $store->all('SELECT * FROM users ORDER BY id');
        $originalRoutines = $store->all('SELECT * FROM routines ORDER BY id');
        $originalLogs = $store->all('SELECT * FROM workout_logs ORDER BY id');
        $originalAssignments = $store->all('SELECT * FROM trainer_responsibilities ORDER BY athleteId');
        $now = new DateTimeImmutable('2026-12-12T12:00:00', TrainingCalendar::local());
        $demo = new TrainingDemo($store);

        self::assertTrue($demo->seed($now));
        self::assertCount(5, (new WeeklyDemo($store))->seed($now));
        self::assertTrue($demo->seedFeedback($now));
        self::assertSame($originalUsers, $store->all('SELECT * FROM users WHERE id <= 7 ORDER BY id'));
        self::assertSame($originalRoutines, $store->all('SELECT * FROM routines WHERE id <= 4 ORDER BY id'));
        self::assertSame($originalLogs, $store->all('SELECT * FROM workout_logs ORDER BY id'));
        self::assertSame($originalAssignments, $store->all('SELECT * FROM trainer_responsibilities WHERE athleteId <= 7 ORDER BY athleteId'));
        $coach = $store->one('SELECT id FROM users WHERE email = ?', ['demo.entrenador@atletalab.test']);
        $third = $store->one(
            'SELECT r.id, r.closedAt, r.isDemo FROM routines r JOIN users u ON u.id = r.athleteId WHERE u.email = ?',
            ['demo.intermedio3@atletalab.test'],
        );
        self::assertNull($third['closedAt']);
        self::assertSame(1, $third['isDemo']);
        $recommender = new RecommendationService($store);
        self::assertSame([], $recommender->ranked(4, 2, 2, false));
        $template = $recommender->ranked(5, 2, 2, true)[0];
        self::assertSame(TrainingDemo::FEEDBACK_TEMPLATE, $template['code']);
        self::assertSame(2, $template['perAthletes']);
        self::assertNull($template['ieh']);

        (new EvaluationService($store))->close((int)$third['id'], (int)$coach['id'], 'completed', $now);

        $ranked = $recommender->ranked(5, 2, 2, true)[0];
        self::assertSame($template['id'], $ranked['id']);
        self::assertSame(3, $ranked['perAthletes']);
        self::assertSame(3, $ranked['outcomeAthletes']);
        self::assertEqualsWithDelta(98.0, $ranked['ieh'], 0.001);
        self::assertFalse($demo->seedFeedback($now->modify('+7 days')));
        self::assertSame($ranked, $recommender->ranked(5, 2, 2, true)[0]);
        $thirdAthlete = $store->one('SELECT id FROM users WHERE email = ?', ['demo.intermedio3@atletalab.test']);
        self::assertNull($recommender->ranked((int)$thirdAthlete['id'], 2, 2, true)[0]['ieh']);
    }

    public function testFeedbackDemoRollsBackOnReservedEmailCollision(): void
    {
        $store = new TrainingStore();
        $now = new DateTimeImmutable('2026-12-12T12:00:00', TrainingCalendar::local());
        $demo = new TrainingDemo($store);
        $demo->seed($now);
        $email = 'demo.intermedio3@atletalab.test';
        $id = $store->insert('users', [
            'email' => $email, 'firstName' => 'Atleta', 'lastName' => 'Existente', 'birthDate' => '1998-01-10',
            'roleId' => 3, 'archetypeId' => 2, 'password' => '*', 'isDemo' => 0,
        ]);
        $original = $store->one('SELECT * FROM users WHERE id = ?', [$id]);
        $this->expectException(RuntimeException::class);
        try {
            $demo->seedFeedback($now);
        } finally {
            self::assertSame($original, $store->one('SELECT * FROM users WHERE id = ?', [$id]));
            self::assertNull($store->one('SELECT id FROM program_templates WHERE code = ?', [TrainingDemo::FEEDBACK_TEMPLATE]));
            self::assertNull($store->one('SELECT id FROM users WHERE email = ?', ['demo.intermedio1@atletalab.test']));
        }
    }

    public function testWeeklyDemoLeavesRealCoachAndExistingRealRoutineUntouched(): void
    {
        $store = new TrainingStore();
        $now = new DateTimeImmutable('2026-12-12T12:00:00', TrainingCalendar::local());
        (new TrainingDemo($store))->seed($now);
        $athleteId = (int)$store->one('SELECT id FROM users WHERE email = ?', ['demo.atleta5@atletalab.test'])['id'];
        $demoCoach = (int)$store->athlete($athleteId)['trainerId'];
        $store->db->update('users', ['isDemo' => 0], ['id' => 2]);
        $store->assignTrainer($athleteId, 2, 1, 'Caso de control del origen.', $now);
        $id = $store->insert('routines', [
            'code' => 'REAL-TORSO', 'title' => 'Torso · Hipertrofia', 'athleteId' => $athleteId,
            'trainerId' => 2, 'objectiveId' => 2, 'isDemo' => 0,
        ]);
        $original = $store->routine($id);
        $weekly = new WeeklyDemo($store);

        self::assertSame(['ALBA', 'BRUNO', 'CLARA', 'DAVID'], array_keys($weekly->seed($now)));
        self::assertSame(2, $store->athlete($athleteId)['trainerId']);
        $store->assignTrainer($athleteId, $demoCoach, 1, 'Responsable sintético restaurado.', $now);

        self::assertSame(['ELENA'], array_keys($weekly->seed($now)));
        self::assertSame($original, $store->routine($id));
    }
}
