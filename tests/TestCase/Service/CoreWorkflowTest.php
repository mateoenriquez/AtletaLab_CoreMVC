<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Service\EvaluationService;
use App\Service\PlanService;
use App\Service\RecommendationService;
use App\Service\SessionService;
use App\Service\TrainingCalendar;
use App\Service\TrainingDemo;
use App\Service\TrainingEngine;
use App\Service\TrainingStore;
use App\Test\Support\TestDatabase;
use Cake\Http\Exception\NotFoundException;
use DateTimeImmutable;
use DomainException;
use PHPUnit\Framework\TestCase;

final class CoreWorkflowTest extends TestCase
{
    private TrainingStore $store;

    protected function setUp(): void
    {
        parent::setUp();
        TestDatabase::reset();
        $this->store = new TrainingStore();
    }

    public function testMixedRepsPartialCoverageAndWarmup(): void
    {
        $metric = (new TrainingEngine())->metrics(['rpe' => 7.0, 'sets' => [
            ['reps' => 10, 'weight' => 1000, 'warmup' => true], ['reps' => 10, 'weight' => 3000, 'warmup' => false],
            ['reps' => 10, 'weight' => 3000, 'warmup' => false], ['reps' => 8, 'weight' => 3000, 'warmup' => false],
            ['reps' => 15, 'weight' => 3000, 'warmup' => false],
        ]], ['sets' => 3, 'reps' => 10, 'weight' => 3000, 'coefficient' => 1.5]);
        self::assertEqualsWithDelta(93.333333, $metric['per'], 0.0001);
        self::assertSame(42.0, $metric['fatigue']);
        self::assertSame(4, $metric['sets']);
    }

    public function testAZeroRepSetContributesToPerAsAMissWithoutAddingFatigue(): void
    {
        $entry = ['rpe' => 8.0, 'sets' => [
            ['reps' => 10, 'weight' => 3000, 'warmup' => false],
            ['reps' => 0, 'weight' => 3000, 'warmup' => false],
            ['reps' => 10, 'weight' => 3200, 'warmup' => false],
        ]];
        $metric = (new TrainingEngine())->metrics($entry, ['sets' => 2, 'reps' => 10, 'weight' => 3000, 'coefficient' => 1.5]);

        self::assertTrue($metric['comparable']);
        self::assertEquals(50, $metric['per']);
        self::assertSame(2, $metric['sets']);
        self::assertSame(1, $metric['comparableSets']);
        self::assertSame(10, $metric['comparableReps']);
        self::assertSame(24.0, $metric['fatigue']);
        self::assertEquals(620, $metric['tonnage']);
    }

    public function testEvaluationApprovalAndClosedWeekCorrectionPreserveVersions(): void
    {
        $week = $this->date('2026-11-16 00:00:00');
        $routineId = $this->publish($week->setTime(6, 0));
        $assignment = array_key_first($this->store->latestPlan($routineId)['snapshot']['items']);
        $sessions = new SessionService($this->store);
        foreach (['+1 day', '+3 days'] as $difference) {
            $time = $week->modify($difference)->setTime(15, 0);
            $post = $this->capture($time, $assignment, [10, 10, 10]);
            self::assertSame('saved', $sessions->capture(4, $routineId, $post, $time->modify('+1 minute')));
            self::assertSame('saved', $sessions->capture(4, $routineId, $post, $time->modify('+2 minutes')));
        }
        $history = $this->store->sessions(4);
        self::assertCount(2, $history);
        $next = $week->modify('+7 days')->setTime(10, 0);
        $service = new EvaluationService($this->store);
        $result = $service->evaluate($routineId, 2, $week, $next);
        self::assertEquals(100, $result['result']['per']);
        self::assertSame('increase', $result['result']['mode']);
        self::assertSame(3075, $result['result']['adjustments'][$assignment]['proposed']);
        self::assertEquals($result['id'], $service->evaluate($routineId, 2, $week, $next)['id']);
        $version = $service->approve((int)$result['id'], 2, [$assignment => '30.75'], 'Carga verificada', $next);
        self::assertSame($version, $service->approve((int)$result['id'], 2, [$assignment => '30.75'], 'Reintento', $next));
        self::assertCount(2, $this->store->versions($routineId));

        $sessionId = (int)$history[0]['id'];
        $correction = $this->capture($week->modify('+1 day'), $assignment, [8, 8, 8]) + [
            'revisionId' => (int)$history[0]['revisionId'], 'reason' => 'Se corrigieron las repeticiones.', 'kind' => 'edit',
        ];
        self::assertSame('pending', $sessions->correct(4, $sessionId, $correction, $next));
        $request = $this->store->one('SELECT id FROM training_corrections WHERE sessionId = ?', [$sessionId]);
        self::assertSame('applied', $sessions->review((int)$request['id'], 2, true, $next));
        $updated = $this->store->latestEvaluation($routineId, '2026-11-16');
        self::assertEquals(90, $updated['result']['per']);
        self::assertEquals(2, $updated['versionNo']);
        self::assertNull($updated['result']['mode']);
        self::assertSame(3075, $this->store->latestPlan($routineId)['snapshot']['items'][$assignment]['weight']);
        self::assertCount(2, $this->store->all('SELECT id FROM training_revisions WHERE sessionId = ?', [$sessionId]));
        self::assertCount(2, $this->store->sessions(4));
        self::assertNotEmpty($this->store->legacyLogs(4));
    }

    public function testDemoRankingExcludesRealEvaluationsAndProvidesTiesAndInsufficientHistory(): void
    {
        $now = $this->date('2026-11-30 10:00:00');
        $demo = new TrainingDemo($this->store);
        self::assertTrue($demo->seed($now));
        self::assertFalse($demo->seed($now));
        $recommender = new RecommendationService($this->store);
        self::assertSame([], $recommender->ranked(4, 1, 2, false));
        $rows = $recommender->ranked(4, 1, 2, true);
        self::assertCount(3, $rows);
        self::assertNotNull($rows[0]['ieh']);
        self::assertSame($rows[0]['ieh'], $rows[1]['ieh']);
        self::assertEquals(25, $rows[2]['abandonment']);
        self::assertNull($recommender->ranked(4, 1, 1, true)[0]['ieh']);
    }

    public function testCorrectionRecalculatesCrossRoutineFatigueOnlyInItsWeek(): void
    {
        $week = $this->date('2026-11-02 00:00:00');
        $routine = $this->publish($week->setTime(6, 0));
        $other = $this->publish($week->setTime(6, 0), ['title' => 'Rutina paralela']);
        $assignment = array_key_first($this->store->latestPlan($routine)['snapshot']['items']);
        $otherAssignment = array_key_first($this->store->latestPlan($other)['snapshot']['items']);
        $sessions = new SessionService($this->store);
        $firstAt = $week->modify('+1 day');
        $secondAt = $firstAt->modify('+7 days');
        $sessions->capture(4, $routine, $this->capture($firstAt, $assignment, [10, 10, 10]), $firstAt);
        $sessions->capture(4, $other, $this->capture($firstAt, $otherAssignment, [10, 10, 10]), $firstAt);
        $sessions->capture(4, $routine, $this->capture($secondAt, $assignment, [10, 10, 10]), $secondAt);
        $now = $week->modify('+14 days');
        $service = new EvaluationService($this->store);
        $first = $service->evaluate($routine, 2, $week, $now);
        $second = $service->evaluate($routine, 2, $week->modify('+7 days'), $now);
        self::assertSame(1, $first['result']['load']['other']['sessions']);
        self::assertSame(0, $second['result']['load']['other']['sessions']);

        $session = $this->store->sessions(4, routineId: $other)[0];
        $void = ['key' => bin2hex(random_bytes(16)), 'kind' => 'void', 'reason' => 'Anular registro duplicado.',
            'revisionId' => (int)$session['revisionId']];
        self::assertSame('pending', $sessions->correct(4, (int)$session['id'], $void, $now));
        $request = $this->store->one('SELECT id FROM training_corrections WHERE requestKey = ?', [$void['key']]);
        self::assertSame('applied', $sessions->review((int)$request['id'], 2, true, $now));
        $reviewed = $this->store->latestEvaluation($routine, $week->format('Y-m-d'));
        self::assertNotEquals($first['id'], $reviewed['id']);
        self::assertSame(0, $reviewed['result']['load']['other']['sessions']);
        self::assertSame($second['id'], $this->store->latestEvaluation($routine, $week->modify('+7 days')->format('Y-m-d'))['id']);
    }

    public function testFatigueRequiresPriorImprovementAndReturnRequiresApproval(): void
    {
        $origin = $this->date('2026-11-02 00:00:00');
        $routineId = $this->publish($origin->setTime(6, 0));
        $assignment = array_key_first($this->store->latestPlan($routineId)['snapshot']['items']);
        $sessions = new SessionService($this->store);
        foreach ([[0, 8, 7], [7, 9, 7], [14, 10, 9.5], [15, 10, 9.5], [16, 10, 9.5], [17, 10, 9.5]] as [$day, $reps, $rpe]) {
            $time = $origin->modify('+' . $day . ' days')->setTime(12, 0);
            $post = $this->capture($time, $assignment, array_fill(0, 3, $reps));
            $post['entries'][$assignment]['rpe'] = number_format($rpe, 1, '.', '');
            self::assertSame('saved', $sessions->capture(4, $routineId, $post, $time->modify('+1 minute')));
        }
        $service = new EvaluationService($this->store);
        $start = $origin->modify('+21 days');
        $deload = $service->evaluate($routineId, 2, $start->modify('-7 days'), $start);
        self::assertTrue($deload['result']['alert']);
        self::assertSame('deload', $deload['result']['mode']);
        self::assertSame(2400, $deload['result']['adjustments'][$assignment]['proposed']);
        self::assertSame(3000, $this->store->latestPlan($routineId)['snapshot']['items'][$assignment]['weight']);
        $service->approve((int)$deload['id'], 2, [$assignment => '24.00'], 'Descarga validada', $start);
        self::assertSame('En Descarga', $this->store->routine($routineId)['status']);
        $end = $start->modify('+7 days');
        $return = $service->evaluate($routineId, 2, $start, $end);
        self::assertSame('return', $return['result']['mode']);
        self::assertSame(3000, $return['result']['adjustments'][$assignment]['proposed']);
        try {
            $service->approve((int)$return['id'], 2, [$assignment => '31.00'], 'Intento de sustituir el peso previo', $end);
            self::fail('El retorno debe conservar el peso previo a la descarga.');
        } catch (DomainException $error) {
            self::assertStringContainsString('pesos previos', $error->getMessage());
        }
        self::assertSame('En Descarga', $this->store->routine($routineId)['status']);
        $service->approve((int)$return['id'], 2, [$assignment => '30.00'], 'Retorno validado', $end);
        self::assertSame('Activa', $this->store->routine($routineId)['status']);
    }

    public function testFatigueDoesNotSkipTheLatestIncomparableAttemptInAPriorWeek(): void
    {
        $start = $this->date('2026-11-02 06:00:00');
        $routineId = $this->publish($start);
        $assignment = array_key_first($this->store->latestPlan($routineId)['snapshot']['items']);
        $sessions = new SessionService($this->store);
        foreach ([[0, 8, '30.00', '7.0'], [7, 9, '30.00', '7.0'], [8, 10, '32.00', '7.0'],
            [14, 10, '30.00', '9.5'], [15, 10, '30.00', '9.5'], [16, 10, '30.00', '9.5'], [17, 10, '30.00', '9.5']] as [$day, $reps, $weight, $rpe]) {
            $at = $start->modify("+{$day} days")->setTime(12, 0);
            $post = $this->capture($at, $assignment, array_fill(0, 3, $reps), $weight);
            $post['entries'][$assignment]['rpe'] = $rpe;
            $sessions->capture(4, $routineId, $post, $at);
        }

        $week = TrainingCalendar::week($start)->modify('+14 days');
        $result = (new EvaluationService($this->store))->evaluate($routineId, 2, $week, $week->modify('+7 days'))['result'];
        self::assertTrue($result['alert']);
        self::assertNull($result['mode']);
        self::assertSame([], $result['adjustments']);
    }

    public function testRoundedAndSaturatedIncreasesRequireManualReview(): void
    {
        $start = $this->date('2026-11-02 06:00:00');
        $routineId = $this->publish($start, ['items' => [
            ['exerciseId' => 1, 'sets' => 3, 'reps' => 10, 'weight' => '0.01'],
            ['exerciseId' => 2, 'sets' => 3, 'reps' => 10, 'weight' => '9999.99'],
        ]]);
        [$first, $second] = array_keys($this->store->latestPlan($routineId)['snapshot']['items']);
        $sessions = new SessionService($this->store);
        foreach ([1, 3] as $day) {
            $at = $start->modify("+{$day} days")->setTime(12, 0);
            $post = $this->capture($at, $first, [10, 10, 10], '0.01');
            $post['entries'] += $this->capture($at, $second, [10, 10, 10], '9999.99')['entries'];
            $sessions->capture(4, $routineId, $post, $at);
        }

        $week = TrainingCalendar::week($start);
        $result = (new EvaluationService($this->store))->evaluate($routineId, 2, $week, $week->modify('+7 days'))['result'];
        self::assertTrue($result['success']);
        self::assertSame(['manual', 'manual'], array_column($result['items'], 'trend'));
        self::assertSame([], $result['adjustments']);
    }

    public function testClosureSelectsTheLastFullyCoveredNormalWeekAndUpdatesAfterCorrections(): void
    {
        $start = $this->date('2026-11-02 06:00:00');
        $routineId = $this->publish($start, ['items' => [
            ['exerciseId' => 1, 'sets' => 3, 'reps' => 10, 'weight' => '30.00'],
            ['exerciseId' => 2, 'sets' => 3, 'reps' => 10, 'weight' => '30.00'],
        ]]);
        [$first, $second] = array_keys($this->store->latestPlan($routineId)['snapshot']['items']);
        $sessions = new SessionService($this->store);
        $at = $start->modify('+1 day');
        $post = $this->capture($at, $first, [10, 10, 10]);
        $post['entries'] += $this->capture($at, $second, [10, 10, 10])['entries'];
        $sessions->capture(4, $routineId, $post, $at);
        $partialAt = $at->modify('+7 days');
        $sessions->capture(4, $routineId, $this->capture($partialAt, $first, [10, 10, 10]), $partialAt);

        $service = new EvaluationService($this->store);
        $closedAt = $start->modify('+14 days');
        $week = TrainingCalendar::week($partialAt);
        $partial = $service->evaluate($routineId, 2, $week, $closedAt);
        self::assertSame(1, $partial['result']['covered']);
        $service->close($routineId, 2, 'completed', $closedAt);
        $firstWeek = $this->store->latestEvaluation($routineId, '2026-11-02');
        self::assertEquals($firstWeek['id'], $this->store->routine($routineId)['finalEvaluationId']);

        $late = $this->capture($partialAt, $second, [9, 9, 9]) + ['reason' => 'Completar el registro de esta semana.'];
        self::assertSame('pending', $sessions->capture(4, $routineId, $late, $closedAt));
        $request = $this->store->one('SELECT id FROM training_corrections WHERE requestKey = ?', [$late['key']]);
        self::assertSame('applied', $sessions->review((int)$request['id'], 2, true, $closedAt));
        $full = $this->store->latestEvaluation($routineId, '2026-11-09');
        self::assertSame(2, $full['result']['covered']);
        self::assertEquals(95, $this->store->routine($routineId)['effectivenessScore']);
        self::assertEquals($full['id'], $this->store->routine($routineId)['finalEvaluationId']);

        $lateSessionId = (int)$this->store->one('SELECT sessionId FROM training_corrections WHERE id = ?', [(int)$request['id']])['sessionId'];
        $void = ['key' => bin2hex(random_bytes(16)), 'kind' => 'void', 'reason' => 'Anular el registro tardío.',
            'revisionId' => (int)$sessions->get(4, $lateSessionId)['revisionId']];
        self::assertSame('pending', $sessions->correct(4, $lateSessionId, $void, $closedAt));
        $request = $this->store->one('SELECT id FROM training_corrections WHERE requestKey = ?', [$void['key']]);
        self::assertSame('applied', $sessions->review((int)$request['id'], 2, true, $closedAt));
        self::assertEquals($firstWeek['id'], $this->store->routine($routineId)['finalEvaluationId']);
        self::assertCount(3, $this->store->all('SELECT id FROM training_evaluations WHERE routineId = ? AND weekStart = ?', [$routineId, '2026-11-09']));
    }

    public function testAnEvaluationEndingInNormalPhasePreservesEarlierDeloadEvidence(): void
    {
        $start = $this->date('2026-11-02 06:00:00');
        $routineId = $this->publish($start);
        $original = $this->store->latestPlan($routineId);
        $assignment = array_key_first($original['snapshot']['items']);
        $sessions = new SessionService($this->store);
        $normalAt = $start->modify('+1 day');
        $sessions->capture(4, $routineId, $this->capture($normalAt, $assignment, [9, 9, 9]), $normalAt);

        $deloadAt = $start->modify('+9 days');
        $snapshot = (new TrainingEngine())->adjustedPlan($original['snapshot'], 'deload', [$assignment => 2400], $deloadAt);
        $deloadUtc = TrainingCalendar::utc($deloadAt);
        $deloadVersion = $this->store->publish($routineId, 2, $snapshot, 'Descarga registrada.', $deloadUtc, $deloadUtc);
        $evaluation = new EvaluationService($this->store);
        $returnedAt = $deloadAt->modify('+7 days');
        $evaluation->returnPlan($routineId, 2, $deloadVersion, 'Retorno a la carga anterior.', $returnedAt);
        $mixedAt = $returnedAt->modify('+1 day');
        $sessions->capture(4, $routineId, $this->capture($mixedAt, $assignment, [10, 10, 10]), $mixedAt);

        $closedAt = $start->modify('+21 days');
        $mixed = $evaluation->evaluate($routineId, 2, TrainingCalendar::week($mixedAt), $closedAt);
        self::assertSame('normal', $mixed['result']['phase']);
        self::assertTrue($mixed['result']['includesDeload']);
        self::assertEquals(100, $mixed['result']['per']);
        $evaluation->close($routineId, 2, 'completed', $closedAt);
        self::assertEquals(90, $this->store->routine($routineId)['effectivenessScore']);
        self::assertNotEquals($mixed['id'], $this->store->routine($routineId)['finalEvaluationId']);
    }

    public function testReassignmentRevokesOldTrainerScope(): void
    {
        $time = $this->date('2026-11-16 06:00:00');
        $routine = $this->publish($time);
        $this->store->assignTrainer(4, 3, 1, 'Cobertura temporal', $time->modify('+1 day'));
        self::assertEquals($routine, $this->store->routine($routine, trainerId: 3)['id']);
        $this->expectException(NotFoundException::class);
        $this->store->routine($routine, trainerId: 2);
    }

    public function testAutomaticIncreaseUsesTheOptInAndSurvivesRetries(): void
    {
        $week = $this->date('2026-11-23 00:00:00');
        $routineId = $this->publish($week->setTime(6, 0), ['maxAutoIncrease' => '2.50']);
        $assignment = array_key_first($this->store->latestPlan($routineId)['snapshot']['items']);
        foreach ([0, 3] as $day) {
            $at = $week->modify('+' . $day . ' days')->setTime(15, 0);
            (new SessionService($this->store))->capture(4, $routineId, $this->capture($at, $assignment, [10, 10, 10]), $at);
        }
        $service = new EvaluationService($this->store);
        $now = $week->modify('+7 days');
        $saved = $service->evaluate($routineId, 2, $week, $now);
        self::assertSame(['evaluated' => false, 'increased' => true, 'returned' => false], $service->process($routineId, 2, $week, $now));
        self::assertSame(['evaluated' => false, 'increased' => false, 'returned' => false], $service->process($routineId, 2, $week, $now));
        $latest = $this->store->latestPlan($routineId);
        self::assertTrue($latest['snapshot']['adjustment']['automatic']);
        self::assertSame(3075, $latest['snapshot']['items'][$assignment]['weight']);
        self::assertCount(2, $this->store->versions($routineId));
        self::assertEquals($latest['id'], $this->store->one('SELECT planVersionId FROM training_approvals WHERE evaluationId = ?', [(int)$saved['id']])['planVersionId']);
    }

    public function testAutomaticIncreaseKeepsManualProposalAfterResponsibilityChanges(): void
    {
        $week = $this->date('2026-11-23 00:00:00');
        $id = $this->publish($week->setTime(6, 0), ['maxAutoIncrease' => '3.00']);
        $assignment = array_key_first($this->store->latestPlan($id)['snapshot']['items']);
        foreach ([0, 3] as $day) {
            $at = $week->modify('+' . $day . ' days')->setTime(15, 0);
            (new SessionService($this->store))->capture(4, $id, $this->capture($at, $assignment, [10, 10, 10]), $at);
        }
        $this->store->assignTrainer(4, 3, 1, 'Relevo', $week->modify('+4 days'));
        $this->store->assignTrainer(4, 2, 1, 'Fin del relevo', $week->modify('+6 days'));
        $service = new EvaluationService($this->store);
        $now = $week->modify('+7 days');
        self::assertSame(['evaluated' => true, 'increased' => false, 'returned' => false], $service->process($id, 2, $week, $now));
        $evaluation = $this->store->latestEvaluation($id, $week->format('Y-m-d'));
        self::assertSame('increase', $evaluation['result']['mode']);
        self::assertTrue($service->canApprove($this->store->routine($id), $evaluation));
    }

    public function testAutomaticReturnRunsAtTheDeadlineWithoutSessions(): void
    {
        $start = $this->date('2026-11-23 17:20:00');
        $id = $this->publish($start->modify('-7 days'));
        $old = $this->store->latestPlan($id);
        $assignment = array_key_first($old['snapshot']['items']);
        $load = (new TrainingEngine())->adjustedPlan($old['snapshot'], 'deload', [$assignment => 2400], $start, 2);
        $load['returnResponsibilityVersion'] = $this->store->responsibilityVersion(4);
        $at = TrainingCalendar::utc($start);
        $this->store->publish($id, 2, $load, 'Descarga con retorno autorizado', $at, $at);
        $service = new EvaluationService($this->store);
        $end = $start->modify('+7 days');
        $week = TrainingCalendar::weekInput(null, $end);
        self::assertFalse($service->process($id, 2, $week, $end->modify('-1 second'))['returned']);
        self::assertTrue($service->process($id, 2, $week, $end)['returned']);
        self::assertFalse($service->process($id, 2, $week, $end)['returned']);
        $latest = $this->store->latestPlan($id);
        self::assertSame(3000, $latest['snapshot']['items'][$assignment]['weight']);
        self::assertTrue($latest['snapshot']['adjustment']['automatic']);
        self::assertCount(3, $this->store->versions($id));
    }

    public function testSharedTemplateRetainsItsVersionAcrossPersonalLoads(): void
    {
        $plans = new PlanService($this->store);
        $at = $this->date('2026-11-23 06:00:00');
        $items = [['exerciseId' => 1, 'weight' => '30.00', 'reps' => 10, 'sets' => 3]];
        $post = ['title' => 'Plan de Lucía', 'objectiveId' => 2, 'templateTitle' => 'Torso inicial', 'items' => $items];
        $first = $plans->publish(4, 2, null, $post, $at);
        $before = $this->store->latestPlan($first);
        $id = $before['snapshot']['templateId'];
        $this->store->db->update('users', ['archetypeId' => 1], ['id' => 5]);
        $second = $plans->publish(5, 2, null, [
            'title' => 'Plan de Mateo', 'objectiveId' => 2, 'templateId' => $id,
            'items' => [array_replace($items[0], ['weight' => '42.50'])],
        ], $at);
        self::assertSame($id, $this->store->latestPlan($second)['snapshot']['templateId']);
        $post['items'][0]['sets'] = 4;
        $post['planVersion'] = $before['id'];
        $post['reason'] = 'Agregar una serie';
        $plans->publish(4, 2, $first, $post, $at->modify('+1 day'));
        $after = $this->store->latestPlan($first)['snapshot']['templateId'];
        self::assertNotSame($id, $after);
        $family = $this->store->all('SELECT code, versionNo, isShared FROM program_templates WHERE id IN (?, ?) ORDER BY id', [$id, $after]);
        self::assertSame($family[0]['code'], $family[1]['code']);
        self::assertEquals([1, 2], array_column($family, 'versionNo'));
        self::assertEquals([1, 1], array_column($family, 'isShared'));
    }

    private function publish(DateTimeImmutable $at, array $extra = []): int
    {
        return (new PlanService($this->store))->publish(4, 2, null, $extra + [
            'title' => 'Press técnico', 'objectiveId' => 2, 'items' => [['exerciseId' => 1, 'weight' => '30.00', 'reps' => 10, 'sets' => 3]],
        ], $at);
    }

    private function date(string $date): DateTimeImmutable
    {
        return new DateTimeImmutable($date, TrainingCalendar::local());
    }

    private function capture(DateTimeImmutable $at, int $assignment, array $reps, string $weight = '30.00'): array
    {
        return [
            'key' => bin2hex(random_bytes(16)), 'trainedAt' => $at->format('Y-m-d\TH:i:s'),
            'entries' => [$assignment => [
                'record' => '1', 'rpe' => '7.0', 'sets' => array_map(static fn(int $value): array => ['weight' => $weight, 'reps' => $value], $reps),
            ]],
        ];
    }
}
