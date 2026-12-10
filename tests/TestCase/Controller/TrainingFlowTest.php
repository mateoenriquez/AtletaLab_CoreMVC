<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Application;
use App\Service\PlanService;
use App\Service\TrainingCalendar;
use App\Service\TrainingDemo;
use App\Service\TrainingEngine;
use App\Service\SessionService;
use App\Service\TrainingStore;
use App\Test\Support\TestDatabase;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

final class TrainingFlowTest extends TestCase
{
    use IntegrationTestTrait;

    protected function setUp(): void
    {
        parent::setUp();
        TestDatabase::reset();
        $this->configApplication(Application::class, [CONFIG]);
    }

    public function testWorkspacesAndRecordOwnership(): void
    {
        $this->asUser(1);
        $this->get('/trainer');
        $this->assertResponseCode(403);
        $this->get('/athlete');
        $this->assertResponseCode(403);
        $this->get('/training-audit/athletes/4');
        $this->assertResponseOk();

        $this->asUser(2);
        $this->get('/trainer');
        $this->assertResponseOk();
        $this->assertResponseContains('Mis atletas');
        $this->assertResponseNotContains('Camila Ríos');
        $this->get('/trainer/athletes/6');
        $this->assertResponseCode(404);
        $this->get('/trainer/routines/3');
        $this->assertResponseCode(404);
        $this->get('/athlete/history');
        $this->assertResponseCode(403);
        $this->get('/users');
        $this->assertResponseCode(403);

        $this->asUser(4);
        $this->get('/athlete');
        $this->assertResponseOk();
        $this->assertResponseContains('Entrenar');
        $this->get('/athlete/routines/2');
        $this->assertResponseCode(404);
        $this->get('/trainer');
        $this->assertResponseCode(403);
        $this->configRequest(['headers' => ['Accept' => 'application/json']]);
        $this->get('/routine-exercises/by-routine/1');
        $this->assertResponseCode(403);
        $this->assertContentType('application/json');
    }

    public function testLoginRedirectsAthleteToItsWorkspace(): void
    {
        $users = TableRegistry::getTableLocator()->get('Users');
        $user = $users->patchEntity($users->get(4), ['password' => 'Atleta-luces-2026']);
        $users->saveOrFail($user);
        $this->enableCsrfToken();
        $this->post('/users/login', ['email' => $user->email, 'password' => 'Atleta-luces-2026']);
        $this->assertRedirect('/athlete');
    }

    public function testRoutineEditorPublishesWithRoleScopeAndActualAuthor(): void
    {
        $store = new TrainingStore();
        $data = [
            'objectiveId' => 2, 'title' => 'Rutina personal de prueba',
            'items' => [['exerciseId' => 1, 'sets' => 2, 'reps' => 10, 'weight' => '20.00']],
        ];
        $store->db->delete('trainer_responsibilities', ['athleteId' => 4]);
        $this->enableCsrfToken();
        $this->asUser(4);
        $this->get('/athlete/routines/add');
        $this->assertResponseOk();
        $this->post('/athlete/routines/add', $data + ['athleteId' => 5]);
        $this->assertResponseCode(302);
        $routine = $store->one('SELECT id, athleteId, trainerId FROM routines WHERE title = ?', [$data['title']]);
        $id = (int)$routine['id'];
        $this->assertSame(4, (int)$routine['athleteId']);
        $this->assertNull($routine['trainerId']);
        $initial = $store->latestPlan($id);
        $this->assertSame(4, (int)$initial['authorId']);
        $this->get('/athlete/routines/1/edit');
        $this->assertResponseCode(404);
        $this->post('/athlete/routines/' . $id . '/edit', [
            'planVersion' => $initial['id'], 'reason' => 'Ajuste de series', 'title' => 'Rutina personal modificada',
            'items' => [['id' => array_key_first($initial['snapshot']['items']), 'exerciseId' => 1, 'sets' => 3, 'reps' => 10, 'weight' => '20.00']],
        ] + $data);
        $this->assertRedirect('/athlete/routines/' . $id);
        $this->assertCount(2, $store->versions($id));
        $this->asUser(5);
        $this->get('/athlete/routines/' . $id . '/edit');
        $this->assertResponseCode(404);

        $this->asUser(2);
        $this->get('/trainer/routines/add?athlete=6');
        $this->assertResponseCode(404);
        $this->post('/trainer/athletes/5/routines/add', ['title' => 'Rutina del entrenador'] + $data);
        $this->assertResponseCode(302);
        $this->asUser(1);
        $this->post('/routines/add?athlete=4', ['title' => 'Rutina del administrador'] + $data);
        $this->assertResponseCode(302);
        $adminRoutine = $store->one('SELECT id FROM routines WHERE title = ?', ['Rutina del administrador']);
        $this->assertSame(1, (int)$store->latestPlan((int)$adminRoutine['id'])['authorId']);
        $this->get('/routines/view/' . $adminRoutine['id']);
        $this->assertResponseOk();
        $this->assertResponseContains('Press de banca');
    }

    public function testAdminSummaryShowsLabeledDemoAndCanFilterToRealActivity(): void
    {
        $store = new TrainingStore();
        (new TrainingDemo($store))->seed(TrainingCalendar::now());
        $this->asUser(1);
        $this->get('/');
        $this->assertResponseOk();
        $this->assertResponseContains('Incluye registros de demostración.');
        $this->assertResponseContains('Torso · Hipertrofia');
        $this->assertResponseContains('· Demostración');
        $this->get('/?demo=0');
        $this->assertResponseOk();
        $this->assertResponseNotContains('Torso · Hipertrofia');
        $this->assertResponseNotContains('· Demostración');
        $this->get('/exercises?q=PRESS_BANCA');
        $this->assertResponseOk();
        $this->assertResponseContains('exercises/press_banca.jpg');
    }

    public function testExerciseHistoryUsesOnlyTheAthletesVisibleToTheRole(): void
    {
        $store = new TrainingStore();
        (new TrainingDemo($store))->seed(TrainingCalendar::now());
        $athlete = $store->one('SELECT id FROM users WHERE email = ?', ['demo.atleta5@atletalab.test']);
        $trainer = $store->one('SELECT id FROM users WHERE email = ?', ['demo.entrenador@atletalab.test']);
        $this->asUser((int)$athlete['id']);
        $this->get('/athlete/exercises/1?athlete=4');
        $this->assertResponseOk();
        $this->assertResponseContains('Carga máxima registrada');
        $this->assertResponseContains('Torso · Hipertrofia');
        $this->get('/athlete/exercises/12');
        $this->assertResponseOk();
        $this->assertResponseContains('No hay registros de este ejercicio');
        $this->assertResponseNotContains('Carga máxima registrada');
        $this->asUser((int)$trainer['id']);
        $this->get('/trainer/exercises/1?athlete=4');
        $this->assertResponseCode(404);
        $this->get('/trainer/exercises/1?athlete=' . $athlete['id']);
        $this->assertResponseOk();
        $this->assertResponseContains('Carga máxima registrada');
    }

    public function testWeeklyReviewShowsTheDayAndRejectsAnotherAthlete(): void
    {
        $store = new TrainingStore();
        $now = TrainingCalendar::now();
        $week = TrainingCalendar::week($now)->modify('-7 days');
        $routineId = (new PlanService($store))->publish(4, 2, null, [
            'title' => 'Fullbody · Lucía', 'objectiveId' => 2, 'days' => [1 => 'Torso'], 'items' => [
                ['exerciseId' => 1, 'day' => 1, 'sets' => 2, 'reps' => 10, 'weight' => '30.00'],
                ['exerciseId' => 4, 'day' => 3, 'sets' => 2, 'reps' => 10, 'weight' => '20.00'],
            ],
        ], $week->setTime(6, 0));
        $store->db->update('routines', ['updatedAt' => TrainingCalendar::utc($now)], ['id' => $routineId]);
        $assignments = array_keys($store->latestPlan($routineId)['snapshot']['items']);
        $trained = $week->setTime(12, 0);
        $payload = ['trainedAt' => $trained->format('Y-m-d\TH:i:s'), 'key' => bin2hex(random_bytes(16)), 'entries' => [
            $assignments[0] => ['record' => '1', 'rpe' => '6.0', 'sets' => [['weight' => '30.00', 'reps' => '10']]],
        ]];
        $this->assertSame('saved', (new SessionService($store))->capture(4, $routineId, $payload, $trained));

        $this->asUser(2);
        $this->get('/trainer/evaluations');
        $this->assertResponseOk();
        $this->assertResponseContains('Fullbody · Lucía');
        $this->assertResponseContains('Adaptación inicial');
        $path = '/trainer/evaluations/athletes/4?routine=' . $routineId;
        $this->get($path);
        $this->assertResponseOk();
        $this->assertResponseContains('300,00 kg·reps');
        $this->assertResponseContains('Press de banca');
        $this->assertResponseContains('Sin sesiones registradas en esta fecha.');
        $this->assertNull($store->latestEvaluation($routineId, $week->format('Y-m-d')));
        $this->get('/trainer/evaluations/athletes/6');
        $this->assertResponseCode(404);

        $this->asUser(4);
        $this->get('/athlete/routines/' . $routineId . '/sessions/add?trainedAt=' . urlencode($trained->format('Y-m-d\TH:i:s')));
        $this->assertResponseOk();
        $this->assertResponseContains('Press de banca');
        $this->assertResponseNotContains('Jalón al pecho');
        $this->get('/athlete/routines/' . $routineId . '/sessions/add?trainedAt=' . urlencode($trained->modify('+1 day')->format('Y-m-d\TH:i:s')));
        $this->assertResponseContains('Día de descanso');
    }

    public function testTrainerCanResumeTemplateWithIncompleteWeights(): void
    {
        $store = new TrainingStore();
        $templateId = $store->insert('program_templates', [
            'code' => 'TEST-DRAFT', 'title' => 'Plan de referencia', 'versionNo' => 1, 'archetypeId' => 1, 'objectiveId' => 2, 'isDemo' => 0, 'isShared' => 1,
            'exercises' => TrainingStore::json([['exerciseId' => 1, 'sets' => 3, 'reps' => 10]]),
        ]);
        $url = '/trainer/athletes/4/routines/add';
        $this->asUser(2);
        $this->get($url . '?objective=2');
        $this->assertResponseOk();
        $this->assertResponseContains('Plan de referencia');
        $this->enableCsrfToken();
        $post = [
            'templateId' => (string)$templateId, 'title' => 'Peso por confirmar', 'objectiveId' => '2',
            'items' => [['exerciseId' => '1', 'sets' => '3', 'reps' => '10', 'weight' => '']],
        ];
        $this->post($url, ['intent' => 'draft'] + $post);
        $this->assertRedirect('/trainer/athletes/4');
        $this->assertNull($store->one('SELECT id FROM routines WHERE templateVersionId = ?', [$templateId]));
        $this->get($url . '?draft=1');
        $this->assertResponseOk();
        $this->assertResponseContains('Peso por confirmar');
        $post['items'][0]['weight'] = '30.50';
        $this->post($url, $post);
        $this->assertResponseCode(302);
        $this->assertNotNull($store->one('SELECT id FROM routines WHERE templateVersionId = ?', [$templateId]));
        $this->assertNull($store->one('SELECT athleteId FROM program_drafts WHERE athleteId = ?', [4]));
    }

    public function testExpiredDeloadShowsExactReturnWithoutSessions(): void
    {
        $store = new TrainingStore();
        $now = TrainingCalendar::now();
        $past = $now->modify('-8 days');
        $routine = (new PlanService($store))->publish(4, 2, null, [
            'title' => 'Descarga de retorno', 'objectiveId' => 2,
            'items' => [['exerciseId' => 1, 'sets' => 3, 'reps' => 10, 'weight' => '30.00']],
        ], $past->modify('-14 days'));
        $original = $store->latestPlan($routine);
        $item = array_key_first($original['snapshot']['items']);
        $snapshot = (new TrainingEngine())->adjustedPlan($original['snapshot'], 'deload', [$item => 2400], $past);
        $at = TrainingCalendar::utc($past);
        $version = $store->publish($routine, 2, $snapshot, 'Descarga aprobada', $at, $at);
        $this->asUser(2);
        $this->get('/trainer/evaluations/athletes/4?routine=' . $routine);
        $this->assertResponseOk();
        $this->assertResponseContains('Retorno a confirmar por el entrenador');
        $this->assertResponseContains('Restaurar pesos previos');
        $this->assertResponseContains('Otras rutinas del atleta');
        $this->enableCsrfToken();
        $this->post('/trainer/routines/' . $routine . '/return', ['note' => 'Descarga cumplida', 'planVersion' => $version]);
        $this->assertRedirect('/trainer/routines/' . $routine);
        $this->assertSame(3000, $store->latestPlan($routine)['snapshot']['items'][$item]['weight']);
        $this->post('/trainer/routines/' . $routine . '/return', ['note' => 'Reintento', 'planVersion' => $version]);
        $this->assertResponseCode(422);
        $this->assertCount(3, $store->versions($routine));
    }

    public function testEveryTrainerCanReplayDemoWithoutTrainingWrites(): void
    {
        $store = new TrainingStore();
        $store->db->delete('trainer_responsibilities', ['trainerId' => 3]);
        $before = $store->one('SELECT COUNT(*) AS n FROM program_versions')['n'];
        $this->asUser(3);
        $path = '/trainer/demo?case=return';
        $this->get($path);
        $this->assertResponseOk();
        $this->assertResponseContains('Restaurar pesos previos');
        $this->enableCsrfToken();
        $this->post($path, ['decision' => 'apply']);
        $this->assertRedirect($path);
        $this->assertSession(true, 'CoreDemoLab.3.return');
        $this->session(['CoreDemoLab' => $this->getSession()->read('CoreDemoLab')]);
        $this->get($path);
        $this->assertResponseContains('Versión 3');
        $this->assertResponseContains('Reiniciar caso');
        $this->post($path, ['decision' => 'reset']);
        $this->assertSession(null, 'CoreDemoLab.3.return');
        $this->session(['CoreDemoLab' => []]);
        $this->get($path);
        $this->assertResponseContains('Restaurar pesos previos');
        $this->assertResponseNotContains('Versión 3');
        $this->assertSame($before, $store->one('SELECT COUNT(*) AS n FROM program_versions')['n']);
        $this->asUser(4);
        $this->get($path);
        $this->assertResponseCode(403);
    }

    public function testTrainerFormAndAthleteLateCaptureWithOwnerReview(): void
    {
        $store = new TrainingStore();
        $week = TrainingCalendar::week(TrainingCalendar::now())->modify('-7 days');
        $service = new PlanService($store);
        $routineId = $service->publish(4, 2, null, [
            'title' => 'Press con revisión', 'objectiveId' => 2,
            'items' => [['exerciseId' => 1, 'sets' => 3, 'reps' => 10, 'weight' => '30.00']],
        ], $week->setTime(7, 0));
        $assignment = array_key_first($store->latestPlan($routineId)['snapshot']['items']);

        $this->asUser(2);
        $this->get('/trainer/athletes/4/routines/add');
        $this->assertResponseOk();
        $this->assertResponseContains('Publicar plan');
        $this->enableCsrfToken();
        $this->post('/trainer/athletes/4/routines/add', [
            'title' => 'Press de prueba HTTP', 'objectiveId' => '2',
            'items' => [['exerciseId' => '1', 'sets' => '3', 'reps' => '10', 'weight' => '35.00']],
        ]);
        $this->assertResponseCode(302);
        $this->get('/trainer/routines/' . $routineId);
        $this->assertResponseOk();

        $this->asUser(4);
        $time = $week->modify('+2 days')->setTime(10, 0)->format('Y-m-d\TH:i:s');
        $url = '/athlete/routines/' . $routineId . '/sessions/add';
        $this->get($url . '?trainedAt=' . urlencode($time));
        $this->assertResponseOk();
        $this->assertResponseContains('Motivo del registro tardío');
        $this->enableCsrfToken();
        $payload = [
            'key' => bin2hex(random_bytes(16)), 'trainedAt' => $time, 'reason' => 'Faltaba registrar las reps.',
            'entries' => [$assignment => ['record' => '1', 'rpe' => '7.0', 'sets' => [['weight' => '30.00', 'reps' => '10']]]],
        ];
        $this->post($url, $payload);
        $this->assertRedirect('/athlete/history');
        $request = $store->one('SELECT id FROM training_corrections WHERE athleteId = ? AND status = ?', [4, 'pending']);
        $this->assertNotNull($request);

        $this->asUser(3);
        $this->get('/trainer/corrections/' . $request['id']);
        $this->assertResponseCode(404);
        $this->asUser(2);
        $this->get('/trainer/corrections/' . $request['id']);
        $this->assertResponseOk();
        $this->assertResponseContains('Aprobar corrección');
        $this->post('/trainer/corrections/' . $request['id'], ['decision' => 'accept']);
        $this->assertResponseCode(302);
        $this->post('/trainer/routines/' . $routineId . '/evaluate', ['weekStart' => $week->format('Y-m-d')]);
        $this->assertResponseCode(302);
        $evaluation = $store->latestEvaluation($routineId, $week->format('Y-m-d'));
        $this->get('/trainer/evaluations/' . $evaluation['id']);
        $this->assertResponseOk();
        $this->assertResponseContains('33,33%');

        $this->get('/trainer/routines/' . $routineId . '?from=' . substr($time, 0, 10) . '&through=' . substr($time, 0, 10));
        $this->assertResponseOk();
        $this->assertResponseContains('Tonelaje 300,00 kg');
        $this->get('/trainer/routines/' . $routineId . '?from=2026-02-30');
        $this->assertResponseCode(422);
        $this->post('/trainer/routines/' . $routineId . '/retire', ['reason' => 'Final del bloque de prueba.']);
        $this->assertResponseCode(302);

        $this->asUser(4);
        $this->get('/athlete/history');
        $this->assertResponseOk();
        $this->assertResponseContains('Press con revisión');
        $this->assertNotNull($store->routine($routineId)['retiredAt']);
        $this->assertCount(1, $store->sessions(4));
    }

    private function asUser(int $id): void
    {
        $this->session(['Auth' => ['id' => $id]]);
    }
}
