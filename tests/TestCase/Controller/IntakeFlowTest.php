<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Application;
use App\Service\EvaluationService;
use App\Service\TrainingCalendar;
use App\Service\TrainingDemo;
use App\Service\TrainingStore;
use App\Test\Support\TestDatabase;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

final class IntakeFlowTest extends TestCase
{
    use IntegrationTestTrait;

    protected function setUp(): void
    {
        parent::setUp();
        TestDatabase::reset();
        $this->configApplication(Application::class, [CONFIG]);
        $this->enableCsrfToken();
    }

    public function testFirstPlanRequiresResponsibleCoachReviewAndSharesMatchingStructures(): void
    {
        $store = new TrainingStore();
        $coach = $store->insert('users', [
            'email' => 'coach@atletalab.test', 'firstName' => 'Eva', 'lastName' => 'Entrenadora',
            'password' => '*', 'birthDate' => '1990-01-01', 'roleId' => 2, 'isDemo' => 0,
        ]);
        $athletes = [$this->intake($store, 'primera', false), $this->intake($store, 'segunda', false)];
        $publish = ['title' => 'Plan de hipertrofia', 'objectiveId' => 2,
            'items' => [['exerciseId' => 1, 'sets' => 3, 'reps' => 10, 'weight' => '20']]];
        $id = $athletes[0];

        $this->asUser($id);
        $this->get('/athlete');
        $this->assertResponseContains('Administración te asignará un entrenador.');
        $this->post('/athlete/routines/add', $publish);
        $this->assertResponseCode(422);

        $this->asUser(1);
        $this->get('/training-audit/athletes/' . $id);
        $this->assertResponseOk();
        $this->assertResponseContains('Evaluación inicial');
        $this->post('/routines/add?athlete=' . $id, $publish);
        $this->assertResponseCode(422);
        foreach ($athletes as $athlete) {
            $this->post('/training-audit/athletes/' . $athlete . '/assign', ['trainerId' => $coach, 'reason' => 'Nuevo ingreso']);
            $this->assertRedirect('/training-audit/athletes/' . $athlete);
        }

        $this->asUser(2);
        $this->post('/trainer/athletes/' . $id . '/intake', ['archetypeId' => 3]);
        $this->assertResponseCode(404);
        $this->asUser($coach);
        $this->get('/trainer/athletes/' . $id);
        $this->assertResponseOk();
        $this->assertResponseContains('action="/trainer/athletes/' . $id . '/intake"');
        $this->assertResponseContains('Guardar revisión inicial');
        $this->post('/trainer/athletes/' . $id . '/routines/add', $publish);
        $this->assertResponseCode(422);

        foreach ($athletes as $athlete) {
            $this->post('/trainer/athletes/' . $athlete . '/intake', ['archetypeId' => 3]);
            $this->assertRedirect('/trainer/athletes/' . $athlete);
            $this->get('/trainer/athletes/' . $athlete . '/routines/add');
            $this->assertResponseOk();
            $this->assertResponseContains('Historial insuficiente para una recomendación.');
            $this->assertResponseContains('Plan inicial · Hipertrofia muscular');
            $this->assertSame(3, (int)$store->athlete($athlete)['archetypeId']);
            $this->assertSame(2, (int)$store->one('SELECT archetypeId FROM athlete_intakes WHERE athleteId = ?', [$athlete])['archetypeId']);

            if ($athlete === $id) {
                $partial = $publish;
                $partial['items'][0]['weight'] = '22.50';
                $partial['items'][] = ['exerciseId' => 3, 'sets' => 3, 'reps' => 10, 'weight' => ''];
                $this->post('/trainer/athletes/' . $athlete . '/routines/add', $partial);
                $this->assertResponseCode(422);
                $this->assertResponseContains('value="22.50"');
                $this->assertSame([], $store->routines($athlete));
            }
            $publish['items'][0]['weight'] = $athlete === $id ? '20' : '27';
            $this->post('/trainer/athletes/' . $athlete . '/routines/add', $publish);
            $this->assertResponseCode(302);
        }

        $programs = $store->all('SELECT id, templateVersionId FROM routines WHERE athleteId IN (?, ?) ORDER BY id', $athletes);
        $this->assertCount(2, $programs);
        $this->assertSame($programs[0]['templateVersionId'], $programs[1]['templateVersionId']);
        $shared = $store->one('SELECT code, isShared FROM program_templates WHERE id = ?', [$programs[0]['templateVersionId']]);
        $this->assertSame(1, (int)$shared['isShared']);
        $this->assertSame(28, strlen($shared['code']));
        $first = $store->latestPlan((int)$programs[0]['id']);
        $second = $store->latestPlan((int)$programs[1]['id']);
        $this->assertSame(2000, array_values($first['snapshot']['items'])[0]['weight']);
        $this->assertSame(2700, array_values($second['snapshot']['items'])[0]['weight']);
        $this->post('/trainer/athletes/' . $id . '/intake', ['archetypeId' => 1]);
        $this->assertResponseCode(422);
    }

    public function testFirstPlanPrefillsScoredTemplateAfterThirdAuditedRun(): void
    {
        $store = new TrainingStore();
        $now = TrainingCalendar::now();
        $fixtures = new TrainingDemo($store);
        $fixtures->seed($now);
        $fixtures->seedFeedback($now);
        $coach = (int)$store->one('SELECT id FROM users WHERE email = ?', ['demo.entrenador@atletalab.test'])['id'];
        $athlete = $this->intake($store, 'siguiente', true);
        $store->assignTrainer($athlete, $coach, 1, 'Caso aislado de registro', $now);
        $this->asUser($coach);
        $this->post('/trainer/athletes/' . $athlete . '/intake', ['archetypeId' => 2]);
        $this->assertResponseCode(302);
        $path = '/trainer/athletes/' . $athlete . '/routines/add';
        $this->get($path);
        $this->assertResponseContains('Historial insuficiente para una recomendación.');

        $third = $store->one('SELECT r.id, r.templateVersionId FROM routines r JOIN users u ON u.id = r.athleteId WHERE u.email = ?', ['demo.intermedio3@atletalab.test']);
        (new EvaluationService($store))->close((int)$third['id'], $coach, 'completed', $now);

        $this->get($path);
        $this->assertResponseOk();
        $this->assertResponseContains('3 atletas con PER comparable');
        $this->assertResponseContains('name="templateId" value="' . $third['templateVersionId'] . '"');
        $this->assertMatchesRegularExpression('/name="items\[0\]\[weight\]" value=""/', (string)$this->_response->getBody());
        $this->assertSame([], $store->routines($athlete));

        $real = $this->intake($store, 'real', false);
        $store->assignTrainer($real, $coach, 1, 'Atleta de otro origen', $now);
        $this->post('/trainer/athletes/' . $real . '/intake', ['archetypeId' => 2]);
        $this->assertResponseCode(302);
        $this->get('/trainer/athletes/' . $real . '/routines/add');
        $this->assertResponseContains('Historial insuficiente para una recomendación.');
        $this->assertResponseNotContains('name="templateId"');
    }

    private function intake(TrainingStore $store, string $alias, bool $demo): int
    {
        $id = $store->insert('users', [
            'email' => $alias . '@atletalab.test', 'firstName' => 'Nuevo', 'lastName' => 'Atleta',
            'password' => '*', 'birthDate' => '2001-01-01', 'roleId' => 3, 'archetypeId' => 2, 'isDemo' => $demo,
        ]);
        $store->db->insert('athlete_intakes', [
            'athleteId' => $id, 'archetypeId' => 2, 'objectiveId' => 2, 'experienceMonths' => 12,
            'weeklySessions' => 3, 'registeredAt' => TrainingCalendar::utc(TrainingCalendar::now()),
        ]);

        return $id;
    }

    private function asUser(int $id): void
    {
        $this->session(['Auth' => ['id' => $id]]);
    }
}
