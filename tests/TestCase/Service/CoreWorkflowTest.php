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
        $service->approve((int)$return['id'], 2, [$assignment => '30.00'], 'Retorno validado', $end);
        self::assertSame('Activa', $this->store->routine($routineId)['status']);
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
        return (new PlanService($this->store))->publish(4, 2, null, [
            'title' => 'Press técnico', 'objectiveId' => 2, 'items' => [['exerciseId' => 1, 'weight' => '30.00', 'reps' => 10, 'sets' => 3]],
        ] + $extra, $at);
    }

    private function date(string $date): DateTimeImmutable
    {
        return new DateTimeImmutable($date, TrainingCalendar::local());
    }

    private function capture(DateTimeImmutable $at, int $assignment, array $reps): array
    {
        return [
            'key' => bin2hex(random_bytes(16)), 'trainedAt' => $at->format('Y-m-d\TH:i:s'),
            'entries' => [$assignment => [
                'record' => '1', 'rpe' => '7.0', 'sets' => array_map(static fn(int $value): array => ['weight' => '30.00', 'reps' => $value], $reps),
            ]],
        ];
    }
}
