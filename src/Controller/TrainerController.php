<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\AthleteIntake;
use App\Service\CoachQueue;
use App\Service\CoreDemoLab;
use App\Service\EvaluationService;
use App\Service\PlanService;
use App\Service\RecommendationService;
use App\Service\SessionService;
use App\Service\TrainingCalendar;
use App\Service\TrainingInput;
use App\Service\TrainingStore;
use App\Service\TrainingEngine;
use App\Service\TrainingSchedule;
use App\Model\Table\RoutinesTable;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use DomainException;

class TrainerController extends TrainingController
{
    protected const AREA_ROLE = 'TRAINER';

    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $trainerId = $this->actorId();
        $athletes = $this->store->athletes($trainerId);
        $pending = (int)$this->store->one('SELECT COUNT(*) AS total FROM training_corrections c '
            . 'JOIN trainer_responsibilities tr ON tr.athleteId = c.athleteId WHERE tr.trainerId = ? AND c.status = ?', [$trainerId, 'pending'])['total'];
        $drafts = $this->store->all('SELECT d.athleteId, u.firstName, u.lastName FROM program_drafts d JOIN users u ON u.id = d.athleteId '
            . 'JOIN program_templates p ON p.id = d.templateId JOIN trainer_responsibilities tr ON tr.athleteId = d.athleteId '
            . 'WHERE tr.trainerId = ? AND p.archetypeId = u.archetypeId AND p.isDemo = u.isDemo ORDER BY d.savedAt DESC', [$trainerId]);
        $this->set(compact('athletes', 'pending', 'drafts') + (new CoachQueue($this->store))->forTrainer($trainerId, TrainingCalendar::now()));
    }

    public function demo(): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        $cases = CoreDemoLab::SCENARIOS;
        $case = $this->request->getQuery('case', 'increase');
        if (!is_string($case) || !isset($cases[$case])) {
            throw new NotFoundException('No se encontró el escenario.');
        }
        $session = $this->request->getSession();
        $key = 'CoreDemoLab.' . $this->actorId() . '.' . $case;
        $applied = $session->read($key) === true;
        $scenario = (new CoreDemoLab())->scenario($case, $applied, TrainingCalendar::now());
        if ($this->request->is('post')) {
            $decision = $this->request->getData('decision');
            if ($decision === 'reset') {
                $session->delete($key);
            } elseif ($decision === 'apply' && $scenario['action'] !== null) {
                $session->write($key, true);
            } else {
                return $this->commandError(new DomainException('Selecciona una acción disponible en la demostración.'));
            }

            return $this->redirect(['action' => 'demo', '?' => ['case' => $case]]);
        }
        $this->set(compact('cases', 'case', 'applied', 'scenario'));

        return null;
    }

    public function athlete(string $id): void
    {
        $this->request->allowMethod(['get']);
        $athlete = $this->store->athlete($this->routeId($id), $this->actorId());
        $intakes = new AthleteIntake($this->store);
        $intake = $intakes->profile((int)$athlete['id']);
        $needsInitialPlan = $intake !== null && $intakes->needsPlan((int)$athlete['id']);
        $needsIntakeReview = $needsInitialPlan && (int)$intake['reviewedBy'] !== $this->actorId();
        $intakeOptions = $needsInitialPlan
            ? array_column($this->store->all('SELECT id, name FROM archetypes ORDER BY id'), 'name', 'id') : [];
        $routines = $this->routineSummaries($this->store->routines((int)$athlete['id']));
        $draft = $this->store->one('SELECT d.savedAt FROM program_drafts d JOIN program_templates p ON p.id = d.templateId '
            . 'WHERE d.athleteId = ? AND p.archetypeId = ? AND p.isDemo = ?',
            [(int)$athlete['id'], (int)$athlete['archetypeId'], (int)$athlete['isDemo']],
        );
        $this->set(compact('athlete', 'routines', 'draft', 'intake', 'needsIntakeReview', 'intakeOptions', 'needsInitialPlan')
            + $this->athleteHistory((int)$athlete['id']));
    }

    public function reviewIntake(string $id): Response
    {
        $this->request->allowMethod(['post']);
        $athleteId = $this->routeId($id);
        try {
            (new AthleteIntake($this->store))->review(
                $athleteId, $this->actorId(), $this->request->getData('archetypeId'), TrainingCalendar::now(),
            );
            $this->Flash->success('Evaluación inicial revisada. Ya puedes preparar el primer plan.');
        } catch (DomainException $error) {
            return $this->commandError($error);
        }

        return $this->redirect(['action' => 'athlete', $athleteId]);
    }

    public function routines(): void
    {
        $this->request->allowMethod(['get']);
        $sql = 'SELECT r.*, u.firstName, u.lastName, o.name AS objective FROM routines r JOIN trainer_responsibilities tr ON tr.athleteId = r.athleteId '
            . 'JOIN users u ON u.id = r.athleteId JOIN roles rr ON rr.id = u.roleId JOIN objectives o ON o.id = r.objectiveId '
            . 'WHERE tr.trainerId = ? AND rr.code = ?';
        $params = [$this->actorId(), 'ATHLETE'];
        $status = $this->request->getQuery('status');
        $statuses = [...RoutinesTable::STATUSES, 'Cerrada', 'Retirada'];
        if ($status === 'Retirada') {
            $sql .= ' AND r.retiredAt IS NOT NULL';
        } elseif ($status === 'Cerrada') {
            $sql .= ' AND r.retiredAt IS NULL AND r.closedAt IS NOT NULL AND r.status <> ?';
            $params[] = 'Completada';
        } elseif (in_array($status, RoutinesTable::STATUSES, true)) {
            $sql .= ' AND r.retiredAt IS NULL AND r.status = ?';
            $params[] = $status;
            if ($status !== 'Completada') {
                $sql .= ' AND r.closedAt IS NULL';
            }
        } else {
            $status = '';
        }
        $archetypeId = $this->positiveId($this->request->getQuery('archetype'));
        if ($archetypeId !== null) {
            $sql .= ' AND u.archetypeId = ?';
            $params[] = $archetypeId;
        }
        $query = $this->request->getQuery('q');
        $search = is_string($query) ? mb_substr(trim($query), 0, 100) : '';
        if ($search !== '') {
            $sql .= ' AND (r.title LIKE ? OR u.firstName LIKE ? OR u.lastName LIKE ?)';
            array_push($params, ...array_fill(0, 3, '%' . $search . '%'));
        }
        $archetypes = array_column($this->store->all('SELECT id, name FROM archetypes ORDER BY name'), 'name', 'id');
        $routines = $this->routineSummaries($this->store->all($sql . ' ORDER BY r.updatedAt DESC, r.id DESC', $params));
        $this->set(compact('routines', 'statuses', 'status', 'archetypeId', 'archetypes', 'search'));
    }

    public function session(string $id): Response
    {
        $this->request->allowMethod(['get']);
        $session = $this->readSession($this->routeId($id));
        $this->store->athlete((int)$session['athleteId'], $this->actorId());
        $this->sessionDisplay($session);
        $this->set('sessionBack', ['action' => 'routine', (int)$session['routineId']]);
        $this->set('sessionBackLabel', 'Volver a la rutina');

        return $this->render('session');
    }

    public function routine(string $id): void
    {
        $this->request->allowMethod(['get']);
        $routine = $this->store->routine($this->routeId($id), trainerId: $this->actorId());
        $athlete = $this->store->athlete((int)$routine['athleteId'], $this->actorId());
        $plan = $this->store->latestPlan((int)$routine['id']);
        $legacyItems = $plan ? [] : (new PlanService($this->store))->assignments((int)$routine['id']);
        $items = $this->exercisePlan($plan['snapshot']['items'] ?? array_map(static fn(array $row): array => [
            'exerciseId' => (int)$row['exerciseId'], 'name' => $row['name'], 'sets' => (int)$row['targetSets'],
            'reps' => (int)$row['targetReps'], 'weight' => (int)round((float)$row['currentWeight'] * 100),
        ], $legacyItems));
        $evaluations = $this->store->all('SELECT id, weekStart, versionNo, result FROM training_evaluations WHERE routineId = ? ORDER BY weekStart DESC, versionNo DESC', [(int)$id]);
        $week = TrainingCalendar::week(TrainingCalendar::now())->modify('-7 days')->format('Y-m-d');
        $versions = array_reverse($this->store->versions((int)$routine['id']));
        $return = $this->returnInfo($routine, $plan, TrainingCalendar::now());
        $policy = $plan['snapshot']['autoProgression'] ?? [];
        $autoProgression = ($policy['trainerId'] ?? null) === $this->actorId()
            && ($policy['responsibilityVersion'] ?? null) === $this->store->responsibilityVersion((int)$athlete['id']);
        $closeEvidence = null;
        if ($routine['closedAt'] !== null && $plan && $routine['templateVersionId']) {
            $template = $this->store->one('SELECT title, isShared FROM program_templates WHERE id = ?', [(int)$routine['templateVersionId']]);
            if (!empty($template['isShared'])) {
                $final = $routine['finalEvaluationId'] ? $this->store->one('SELECT result FROM training_evaluations WHERE id = ?', [(int)$routine['finalEvaluationId']]) : null;
                $closeEvidence = $template + RecommendationService::score([[
                    'athleteId' => (int)$athlete['id'], 'closeReason' => $routine['closeReason'],
                    'result' => $final['result'] ?? null, 'snapshot' => TrainingStore::json($plan['snapshot']),
                ]]);
            }
        }
        $this->set(compact('routine', 'athlete', 'plan', 'items', 'evaluations', 'week', 'versions', 'return', 'autoProgression', 'closeEvidence')
            + $this->sessionHistory((int)$athlete['id'], (int)$routine['id']));
    }

    public function addRoutine(string $id): ?Response
    {
        $this->request->allowMethod(['get', 'post']);

        return $this->routineForm($this->store->athlete($this->routeId($id), $this->actorId()), null, ['action' => 'addRoutine', $id]);
    }

    public function selectRoutineAthlete(): ?Response
    {
        $this->request->allowMethod(['get']);
        $requested = $this->request->getQuery('athlete');
        if ($requested !== null) {
            $id = $this->positiveId($requested) ?? throw new NotFoundException('No se encontró el atleta.');
            $this->store->athlete($id, $this->actorId());

            return $this->redirect(['action' => 'addRoutine', $id]);
        }

        return $this->chooseRoutineAthlete($this->store->athletes($this->actorId()));
    }

    public function editRoutine(string $id): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        $routine = $this->store->routine($this->routeId($id), trainerId: $this->actorId());
        $athlete = $this->store->athlete((int)$routine['athleteId'], $this->actorId());

        return $this->routineForm($athlete, $routine, ['action' => 'editRoutine', $id]);
    }

    public function evaluate(string $id): Response
    {
        $this->request->allowMethod(['post']);
        try {
            $now = TrainingCalendar::now();
            $week = TrainingCalendar::weekInput($this->request->getData('weekStart'), $now);
            $evaluation = (new EvaluationService($this->store))->evaluate($this->routeId($id), $this->actorId(), $week, $now);
        } catch (DomainException $error) {
            return $this->commandError($error);
        }

        return $this->redirect(['action' => 'evaluation', $evaluation['id']]);
    }

    public function evaluations(): void
    {
        $this->request->allowMethod(['get']);
        $athletes = $this->store->all(
            'SELECT u.id, u.firstName, u.lastName, a.name AS archetype, r.title, r.status, o.name AS objective '
            . 'FROM trainer_responsibilities tr JOIN users u ON u.id = tr.athleteId JOIN roles rr ON rr.id = u.roleId '
            . 'LEFT JOIN archetypes a ON a.id = u.archetypeId '
            . 'LEFT JOIN routines r ON r.id = (SELECT p.id FROM routines p WHERE p.athleteId = u.id AND p.closedAt IS NULL '
            . 'AND p.retiredAt IS NULL AND p.status <> ? ORDER BY p.updatedAt DESC, p.id DESC LIMIT 1) '
            . 'LEFT JOIN objectives o ON o.id = r.objectiveId WHERE tr.trainerId = ? AND rr.code = ? ORDER BY u.lastName, u.firstName',
            ['Completada', $this->actorId(), 'ATHLETE'],
        );
        $evaluations = $this->store->all(
            'SELECT e.id, e.weekStart, e.versionNo, r.title, u.firstName, u.lastName FROM training_evaluations e JOIN routines r ON r.id = e.routineId '
            . 'JOIN trainer_responsibilities tr ON tr.athleteId = r.athleteId JOIN users u ON u.id = r.athleteId JOIN roles rr ON rr.id = u.roleId '
            . 'WHERE tr.trainerId = ? AND rr.code = ? ORDER BY e.weekStart DESC, e.versionNo DESC', [$this->actorId(), 'ATHLETE'],
        );
        $this->set(compact('athletes', 'evaluations'));
    }

    public function weeklyReview(string $id): void
    {
        $this->request->allowMethod(['get']);
        $athleteId = $this->routeId($id);
        $athlete = $this->store->athlete($athleteId, $this->actorId());
        $routines = $this->store->routines($athleteId);
        $current = $this->store->routines($athleteId, true)[0] ?? $routines[0] ?? null;
        $params = $this->request->getQuery();
        $routine = array_key_exists('routine', $params)
            ? $this->store->routine($this->positiveId($params['routine']) ?? throw new NotFoundException(), $athleteId)
            : $current;
        $now = TrainingCalendar::now();
        $lastWeek = TrainingCalendar::weekInput(null, $now);
        $defaultWeek = $routine && $routine['isDemo']
            ? ($this->store->one('SELECT weekStart FROM training_evaluations WHERE routineId = ? AND weekStart <= ? ORDER BY weekStart DESC LIMIT 1',
                [(int)$routine['id'], $lastWeek->format('Y-m-d')])['weekStart'] ?? null)
            : null;
        try {
            $week = TrainingCalendar::weekInput($params['week'] ?? $defaultWeek, $now);
        } catch (DomainException $error) {
            $this->validationError($error);
            $week = $lastWeek;
        }
        $weekKey = $week->format('Y-m-d');
        $days = [];
        foreach (TrainingSchedule::DAYS as $number => $label) {
            $date = $week->modify('+' . ($number - 1) . ' days');
            $days[$date->format('Y-m-d')] = ['date' => $date, 'label' => $label, 'volume' => 0, 'sets' => 0, 'sessions' => []];
        }
        $result = $published = $approval = $objective = $return = $plan = null;
        if ($routine) {
            $engine = new TrainingEngine();
            ['result' => $result, 'weekly' => $weekly] = (new EvaluationService($this->store, $engine))->preview($routine, $week);
            $plan = $this->store->latestPlan((int)$routine['id']);
            $return = $this->returnInfo($routine, $plan, $now);
            $published = $this->store->latestEvaluation((int)$routine['id'], $weekKey);
            if ($published) {
                $approval = $this->store->one('SELECT id FROM training_approvals WHERE evaluationId = ?', [(int)$published['id']]);
            }
            $objective = $this->store->one('SELECT name FROM objectives WHERE id = ?', [(int)$routine['objectiveId']])['name'] ?? null;
            foreach ($weekly as $session) {
                $date = TrainingCalendar::fromUtc($session['trainedAt']);
                $line = ['id' => $session['id'], 'title' => $session['title'], 'date' => $date, 'own' => $session['ownRoutine'], 'fatigue' => 0, 'entries' => []];
                $day = &$days[$date->format('Y-m-d')];
                foreach ($session['entries'] as $key => $entry) {
                    $item = $session['snapshot']['items'][$key];
                    $metrics = $engine->metrics($entry, $item);
                    $line['entries'][] = [
                        'name' => $item['name'], 'rpe' => $entry['rpe'], 'sets' => $entry['sets'], 'volume' => $metrics['tonnage'],
                        'target' => [$item['sets'], $item['reps'], $item['weight']], 'per' => $metrics['per'],
                    ];
                    $day['sets'] += $metrics['sets'];
                    $day['volume'] += $metrics['tonnage'];
                    $line['fatigue'] += $metrics['fatigue'];
                }
                $day['sessions'][] = $line;
                unset($day);
            }
        }
        $canPublish = $routine !== null && $plan === null && $athlete['archetypeId'] !== null
            && $routine['closedAt'] === null && $routine['retiredAt'] === null && $routine['status'] !== 'Completada';
        $this->set(compact('athlete', 'routines', 'routine', 'days', 'result', 'published', 'approval', 'objective', 'week', 'weekKey', 'lastWeek', 'return', 'plan', 'canPublish'));
    }

    private function returnInfo(array $routine, ?array $version, \DateTimeImmutable $now): ?array
    {
        if ($routine['closedAt'] !== null || $routine['retiredAt'] !== null || $routine['status'] === 'Completada'
            || ($version['snapshot']['phase'] ?? '') !== 'deload') {
            return null;
        }

        $service = new EvaluationService($this->store);

        return [
            'due' => $service->returnDue($version, $now),
            'until' => TrainingCalendar::fromUtc($version['snapshot']['deloadUntil']),
            'versionId' => (int)$version['id'],
            'authorized' => $service->autoReturnAuthorized($version['snapshot'], (int)$routine['athleteId'], $this->actorId()),
            'weights' => (new TrainingEngine())->returnAdjustments($version['snapshot']),
        ];
    }

    public function evaluation(string $id): void
    {
        $this->request->allowMethod(['get']);
        $evaluation = $this->evaluationRow($this->routeId($id));
        $routine = $this->store->routine((int)$evaluation['routineId'], trainerId: $this->actorId());
        $athlete = $this->store->athlete((int)$routine['athleteId'], $this->actorId());
        $approval = $this->store->one('SELECT * FROM training_approvals WHERE evaluationId = ?', [(int)$evaluation['id']]);
        $reviewed = $this->store->one('SELECT * FROM training_attention WHERE evaluationId = ?', [(int)$evaluation['id']]);
        $service = new EvaluationService($this->store);
        $canApprove = $service->canApprove($routine, $evaluation);
        $recommendations = $this->evaluationRecommendations($routine, $evaluation['result']);
        $reference = $recommendations[0] ?? null;
        $allowTemplateUse = $reference !== null && (int)$reference['archetypeId'] === (int)$athlete['archetypeId']
            && (bool)$reference['isDemo'] === (bool)$athlete['isDemo'];
        $this->set(compact('evaluation', 'routine', 'athlete', 'canApprove', 'approval', 'recommendations', 'reviewed', 'allowTemplateUse'));
    }

    public function approve(string $id): Response
    {
        $this->request->allowMethod(['post']);
        try {
            (new EvaluationService($this->store))->approve(
                $this->routeId($id), $this->actorId(), $this->request->getData('weights'), $this->request->getData('note'), TrainingCalendar::now(),
                $this->request->getData('autoReturn') === '1',
            );
            $this->Flash->success('Ajuste aprobado. La carga corresponde a una nueva versión del plan.');
        } catch (DomainException $error) {
            return $this->commandError($error);
        }

        return $this->redirect(['action' => 'evaluation', $id]);
    }

    public function confirmReturn(string $id): Response
    {
        $this->request->allowMethod(['post']);
        try {
            $version = TrainingInput::integer($this->request->getData('planVersion'), 1, 2147483647, 'la versión');
            (new EvaluationService($this->store))->returnPlan(
                $this->routeId($id), $this->actorId(), $version, $this->request->getData('note'), TrainingCalendar::now(),
            );
            $this->Flash->success('Retorno publicado. Se restauraron los pesos previos en una nueva versión.');
        } catch (DomainException $error) {
            return $this->commandError($error);
        }

        return $this->redirect(['action' => 'routine', $id]);
    }

    public function cancelAutoReturn(string $id): Response
    {
        $this->request->allowMethod(['post']);
        try {
            $version = TrainingInput::integer($this->request->getData('planVersion'), 1, 2147483647, 'la versión');
            (new EvaluationService($this->store))->cancelAutoReturn($this->routeId($id), $this->actorId(), $version, TrainingCalendar::now());
            $this->Flash->success('El retorno requerirá confirmación del entrenador.');
        } catch (DomainException $error) {
            return $this->commandError($error);
        }

        return $this->redirect(['action' => 'routine', $id]);
    }

    public function resolveReview(string $id): Response
    {
        $this->request->allowMethod(['post']);
        $evaluation = $this->evaluationRow($this->routeId($id));
        $routine = $this->store->routine((int)$evaluation['routineId'], trainerId: $this->actorId());
        try {
            $note = TrainingInput::reason($this->request->getData('reviewNote'));
            $this->store->forAthlete((int)$routine['athleteId'], function () use ($evaluation, $routine, $note): void {
                $this->store->athlete((int)$routine['athleteId'], $this->actorId());
                if (!$this->store->one('SELECT evaluationId FROM training_attention WHERE evaluationId = ?', [(int)$evaluation['id']])) {
                    $this->store->db->insert('training_attention', [
                        'evaluationId' => (int)$evaluation['id'], 'authorId' => $this->actorId(),
                        'reviewedAt' => TrainingCalendar::utc(TrainingCalendar::now()), 'note' => $note,
                    ]);
                }
            });
            $this->Flash->success('Revisión registrada.');
        } catch (DomainException $error) {
            return $this->commandError($error);
        }

        return $this->redirect(['action' => 'index']);
    }

    public function corrections(): void
    {
        $this->request->allowMethod(['get']);
        $corrections = $this->store->all(
            'SELECT c.*, u.firstName, u.lastName, r.title FROM training_corrections c JOIN users u ON u.id = c.athleteId '
            . 'JOIN roles rr ON rr.id = u.roleId JOIN routines r ON r.id = c.routineId JOIN trainer_responsibilities tr ON tr.athleteId = u.id '
            . 'WHERE tr.trainerId = ? AND rr.code = ? ORDER BY CASE WHEN c.status = ? THEN 0 ELSE 1 END, c.id DESC', [$this->actorId(), 'ATHLETE', 'pending'],
        );
        $this->set(compact('corrections'));
    }

    public function correction(string $id): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        $correction = $this->store->one('SELECT * FROM training_corrections WHERE id = ?', [$this->routeId($id)]);
        if (!$correction) {
            throw new NotFoundException('No se encontró la solicitud.');
        }
        $athlete = $this->store->athlete((int)$correction['athleteId'], $this->actorId());
        if ($this->request->is('post')) {
            $decision = $this->request->getData('decision');
            if (!in_array($decision, ['accept', 'reject'], true)) {
                return $this->commandError(new DomainException('Selecciona una decisión para la solicitud.'));
            }
            $status = (new SessionService($this->store))->review((int)$id, $this->actorId(), $decision === 'accept', TrainingCalendar::now());
            $this->Flash->success(match ($status) {
                'applied' => 'Corrección aplicada. Se preservaron las versiones anteriores.',
                'obsolete' => 'El registro cambió. La solicitud quedó obsoleta.',
                default => 'Solicitud revisada.',
            });

            return $this->redirect(['action' => 'correction', $id]);
        }
        $row = $this->store->one('SELECT snapshot FROM program_versions WHERE id = ?', [(int)$correction['planVersionId']]);
        $items = TrainingStore::decode($row['snapshot'])['items'];
        $prior = $correction['baseRevisionId'] ? $this->store->one('SELECT entries FROM training_revisions WHERE id = ?', [(int)$correction['baseRevisionId']]) : null;
        $oldEntries = $prior ? TrainingStore::decode($prior['entries']) : [];
        $newEntries = TrainingStore::decode($correction['entries']);
        $this->set(compact('correction', 'athlete', 'items', 'oldEntries', 'newEntries'));

        return null;
    }

    public function close(string $id): Response
    {
        $this->request->allowMethod(['post']);
        try {
            (new EvaluationService($this->store))->close($this->routeId($id), $this->actorId(), $this->request->getData('reason'), TrainingCalendar::now());
            $this->Flash->success('Ejecución cerrada. Su historial sigue disponible.');
        } catch (DomainException $error) {
            return $this->commandError($error);
        }

        return $this->redirect(['action' => 'routine', $id]);
    }

    public function retire(string $id): Response
    {
        $this->request->allowMethod(['post']);
        try {
            (new PlanService($this->store))->retire($this->routeId($id), $this->actorId(), $this->actorId(), $this->request->getData('reason'), TrainingCalendar::now());
            $this->Flash->success('Rutina retirada. Su historial sigue disponible.');
        } catch (DomainException $error) {
            return $this->commandError($error);
        }

        return $this->redirect(['action' => 'routine', $id]);
    }
}
