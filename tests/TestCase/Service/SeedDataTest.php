<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Service\TrainingCalendar;
use App\Service\TrainingStore;
use App\Service\WeeklyDemo;
use App\Test\Support\TestDatabase;
use DateTimeImmutable;
use DomainException;
use PHPUnit\Framework\TestCase;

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
}
