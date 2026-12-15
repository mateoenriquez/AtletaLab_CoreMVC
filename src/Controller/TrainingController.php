<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Table\ExercisesTable;
use App\Service\AthleteIntake;
use App\Service\ExerciseCatalog;
use App\Service\ExerciseHistory;
use App\Service\PlanService;
use App\Service\RecommendationService;
use App\Service\TrainingCalendar;
use App\Service\TrainingEngine;
use App\Service\TrainingStore;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use DomainException;

abstract class TrainingController extends AppController
{
    protected TrainingStore $store;

    public function initialize(): void
    {
        parent::initialize();
        $this->store = new TrainingStore();
        if (static::AREA_ROLE !== 'ADMIN') {
            $this->viewBuilder()->setLayout('training');
            $this->set('area', static::AREA_ROLE);
        }
    }

    public function exercises(): Response
    {
        $this->request->allowMethod(['get']);
        $text = $this->request->getQuery('q');
        $text = is_string($text) ? mb_substr(trim($text), 0, 100) : '';
        $muscleGroups = ExercisesTable::MUSCLE_GROUPS;
        $equipmentOptions = ExerciseCatalog::equipment();
        $group = $this->request->getQuery('group');
        $equipment = $this->request->getQuery('equipment');
        $group = in_array($group, $muscleGroups, true) ? $group : '';
        $equipment = in_array($equipment, $equipmentOptions, true) ? $equipment : '';
        $exercises = (new ExerciseCatalog($this->store))->browse($text, $group, $equipment);
        $this->set(compact('text', 'group', 'equipment', 'muscleGroups', 'equipmentOptions', 'exercises'));
        $this->viewBuilder()->setTemplatePath('Training/Exercises');

        return $this->render('index');
    }

    public function exercise(string $id): Response
    {
        $this->request->allowMethod(['get']);
        $exercise = (new ExerciseCatalog($this->store))->get($this->routeId($id));
        $athletes = [];
        $athleteId = $this->actorId();
        $coaching = static::AREA_ROLE === 'TRAINER';
        if ($coaching) {
            $athletes = $this->store->athletes($this->actorId());
            $requested = $this->request->getQuery('athlete');
            $athleteId = $requested === null ? (int)($athletes[0]['id'] ?? 0) : $this->routeAthlete($requested);
        }
        $windows = ['4' => '4 semanas', '12' => '12 semanas', '24' => '24 semanas', 'all' => 'Todo el historial'];
        $window = $this->request->getQuery('period');
        $window = is_string($window) && isset($windows[$window]) ? $window : '12';
        $since = $window === 'all' ? null : TrainingCalendar::now()->modify('-' . $window . ' weeks')->setTime(0, 0);
        $records = $athleteId ? (new ExerciseHistory($this->store))->forAthlete($athleteId, (int)$id, $since) : ['history' => [], 'legacy' => []];
        $this->set(compact('exercise', 'athletes', 'athleteId', 'coaching', 'windows', 'window') + $records);
        $this->viewBuilder()->setTemplatePath('Training/Exercises');

        return $this->render('view');
    }

    private function routeAthlete(mixed $requested): int
    {
        $id = $this->positiveId($requested);
        if ($id === null) {
            throw new NotFoundException('No se encontró el atleta.');
        }
        $this->store->athlete($id, $this->actorId());

        return $id;
    }

    protected function routineSummaries(array $routines): array
    {
        if (!$routines) {
            return [];
        }
        $ids = array_map('intval', array_column($routines, 'id'));
        $sql = 'SELECT a.routineId, a.targetSets AS sets, e.id, e.name, e.code, e.muscleGroup FROM routine_exercises a JOIN exercises e ON e.id = a.exerciseId '
            . 'WHERE a.retiredAt IS NULL AND a.routineId IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY a.id';
        $rows = [];
        foreach ($this->store->all($sql, $ids) as $exercise) {
            $rows[(int)$exercise['routineId']][] = ExerciseCatalog::decorate($exercise);
        }
        foreach ($routines as &$routine) {
            $routine['exerciseList'] = $rows[(int)$routine['id']] ?? [];
        }
        unset($routine);

        return $routines;
    }

    protected function exercisePlan(array $items): array
    {
        return (new ExerciseCatalog($this->store))->forPlan($items);
    }

    protected function routineForm(array $athlete, ?array $routine, array $formUrl): ?Response
    {
        $service = new PlanService($this->store);
        $intakes = new AthleteIntake($this->store);
        $data = $this->request->getData();
        $trainer = static::AREA_ROLE === 'TRAINER';
        $athleteId = (int)$athlete['id'];
        try {
            $initial = $intakes->requireFirstCoach($athleteId, $this->actorId(), $trainer);
        } catch (DomainException $error) {
            return $this->commandError($error);
        }
        if ($this->request->is('post')) {
            try {
                if ($trainer && !$routine && ($data['intent'] ?? '') === 'draft') {
                    $service->saveDraft((int)$athlete['id'], $this->actorId(), $data, TrainingCalendar::now());
                    $this->Flash->success('Borrador guardado. Puedes retomar el plan desde el perfil del atleta.');

                    return $this->redirect(['action' => 'athlete', $athlete['id']]);
                }
                $id = $service->publish((int)$athlete['id'], $this->actorId(), $routine ? (int)$routine['id'] : null, $data, TrainingCalendar::now());
                $this->Flash->success('Se publicó una versión del plan.');

                return $this->redirect(static::AREA_ROLE === 'ADMIN'
                    ? ['controller' => 'Routines', 'action' => 'view', $id]
                    : ['action' => 'routine', $id]);
            } catch (DomainException $error) {
                $this->validationError($error);
            }
        }
        $dayLabels = [];
        $template = null;
        $draft = [];
        $planVersion = 0;
        $maxAutoIncrease = '';
        $items = [];
        $objectives = $this->store->all('SELECT id, name, targetRepMin, targetRepMax FROM objectives ORDER BY name');
        $goals = array_column($objectives, null, 'id');
        $requestedObjective = $this->request->getQuery('objective');
        $referenceObjective = $this->positiveId($initial ? ($data['objectiveId'] ?? $requestedObjective) : $requestedObjective);
        if ($initial && ($referenceObjective === null || !isset($goals[$referenceObjective]))) {
            $referenceObjective = (int)$intakes->profile($athleteId)['objectiveId'];
        }
        $references = [];
        $recommendation = null;
        $starterTitle = null;
        if ($trainer && !$routine && $referenceObjective !== null) {
            $references = (new RecommendationService($this->store))->ranked(
                $athleteId, (int)$athlete['archetypeId'], $referenceObjective, (bool)$athlete['isDemo'],
            );
        }
        if ($routine) {
            $published = $this->store->latestPlan((int)$routine['id']);
            $planVersion = (int)($published['id'] ?? 0);
            $dayLabels = $published['snapshot']['days'] ?? [];
            $policy = $published['snapshot']['autoProgression'] ?? [];
            if ($trainer && (int)($policy['trainerId'] ?? 0) === $this->actorId()
                && ($policy['responsibilityVersion'] ?? null) === $this->store->responsibilityVersion((int)$athlete['id'])) {
                $maxAutoIncrease = PlanService::decimal($policy['maxBasisPoints']);
            }
            foreach ($service->assignments((int)$routine['id']) as $row) {
                $items[] = ['id' => $row['id'], 'exerciseId' => $row['exerciseId'], 'sets' => $row['targetSets'], 'reps' => $row['targetReps'],
                    'weight' => $row['currentWeight'], 'day' => $published['snapshot']['items'][$row['id']]['day'] ?? ''];
            }
        } elseif ($trainer) {
            $templateId = $data['templateId'] ?? $this->request->getQuery('template');
            $templateId = $this->positiveId($templateId);
            if (!$this->request->is('post') && $this->request->getQuery('draft') === '1') {
                $saved = $this->store->one('SELECT * FROM program_drafts WHERE athleteId = ?', [(int)$athlete['id']]);
                if (!$saved) {
                    throw new NotFoundException('No se encontró un borrador para este atleta.');
                }
                $templateId = (int)$saved['templateId'];
                $draft = TrainingStore::decode($saved['payload']);
                $dayLabels = $draft['days'] ?? [];
            }
            if ($initial && $templateId === null && !$this->request->is('post') && $this->request->getQuery('base') !== '1'
                && isset($references[0]['ieh'])) {
                $templateId = (int)$references[0]['id'];
            }
            if ($templateId !== null) {
                $template = $service->templateFor($athlete, $templateId);
                foreach ($draft['items'] ?? TrainingStore::decode($template['exercises']) as $row) {
                    $items[] = $row + ['id' => 0, 'weight' => ''];
                }
                foreach ($references as $reference) {
                    if ((int)$reference['id'] === $templateId && $reference['ieh'] !== null) {
                        $recommendation = $reference;
                        break;
                    }
                }
            } elseif ($initial && isset($goals[$referenceObjective])) {
                $starterTitle = mb_substr('Plan inicial · ' . $goals[$referenceObjective]['name'], 0, 100);
                $items = $intakes->baseStructure($athlete, $goals[$referenceObjective]);
            }
        }
        if ($routine && $this->request->is('post') && is_scalar($data['planVersion'] ?? null)) {
            $planVersion = (int)$data['planVersion'];
        }
        $items = is_array($data['items'] ?? null) ? $data['items'] : $items;
        $items = array_values(array_filter(array_slice($items, 0, 30), 'is_array'));
        if (!$template && (!$items || (count($items) < 30 && !empty($items[array_key_last($items)]['exerciseId'])))) {
            $items[] = [];
        }
        $exercises = $this->store->all('SELECT id, code, name, muscleGroup FROM exercises ORDER BY muscleGroup, name');
        $back = match (static::AREA_ROLE) {
            'ADMIN' => ['controller' => 'Routines', 'action' => 'index'],
            'ATHLETE' => $routine ? ['action' => 'routine', $routine['id']] : ['action' => 'routines'],
            default => $routine ? ['action' => 'routine', $routine['id']] : ['action' => 'athlete', $athlete['id']],
        };
        $backLabel = $routine && static::AREA_ROLE !== 'ADMIN' ? $routine['title']
            : ($trainer ? $athlete['firstName'] . ' ' . $athlete['lastName'] : 'Rutinas');
        $this->set(compact('athlete', 'routine', 'template', 'items', 'planVersion', 'exercises', 'objectives', 'references', 'referenceObjective', 'draft', 'dayLabels', 'trainer', 'back', 'backLabel', 'formUrl', 'maxAutoIncrease', 'initial', 'recommendation', 'starterTitle'));
        $this->viewBuilder()->setTemplatePath('Training')->setTemplate('routine_form');

        return null;
    }

    protected function chooseRoutineAthlete(array $athletes): ?Response
    {
        $this->set(compact('athletes'));
        $this->viewBuilder()->setTemplatePath('Training')->setTemplate('routine_athlete');

        return null;
    }

    protected function actorId(): int
    {
        return (int)$this->currentUser->id;
    }

    protected function validationError(DomainException $error): void
    {
        $this->Flash->error($error->getMessage());
        $this->setResponse($this->getResponse()->withStatus(422));
    }

    protected function commandError(DomainException $error): Response
    {
        return $this->renderTrainingError($error->getMessage());
    }

    private function renderTrainingError(string $message): Response
    {
        $this->setResponse($this->getResponse()->withStatus(422));
        $this->set('errorMessage', $message);
        $this->viewBuilder()->setTemplatePath('Training');

        return $this->render('blocked');
    }

    protected function evaluationRow(int $id): array
    {
        $row = $this->store->one('SELECT * FROM training_evaluations WHERE id = ?', [$id]);
        if (!$row) {
            throw new NotFoundException('No se encontró la evaluación.');
        }

        return TrainingStore::evaluationRow($row);
    }

    protected function evaluationRecommendations(array $routine, array $result): array
    {
        if (!$result['planId'] || (!$result['deficient'] && $this->request->getQuery('templates') !== '1')) {
            return [];
        }
        $plan = $this->store->one('SELECT snapshot FROM program_versions WHERE id = ? AND routineId = ?', [
            (int)$result['planId'], (int)$routine['id'],
        ]);
        if ($plan === null) {
            return [];
        }
        $rules = TrainingStore::decode($plan['snapshot'])['rules'];

        return (new RecommendationService($this->store))->ranked(
            (int)$routine['athleteId'], $rules['archetypeId'], $rules['objectiveId'], (bool)$routine['isDemo'],
        );
    }

    protected function sessionHistory(int $id, ?int $routineId = null): array
    {
        $from = $this->request->getQuery('from');
        $through = $this->request->getQuery('through');
        $sessions = [];
        try {
            [$after, $before] = TrainingCalendar::dateRange($from, $through);
            $sessions = array_reverse($this->store->sessions($id, before: $before, after: $after, routineId: $routineId));
        } catch (DomainException $error) {
            $this->validationError($error);
        }

        return [
            'sessions' => $sessions,
            'totals' => (new TrainingEngine())->totals($sessions),
            'from' => is_string($from) ? $from : '',
            'through' => is_string($through) ? $through : '',
        ];
    }

    protected function athleteHistory(int $id): array
    {
        return [
            'legacy' => $this->store->legacyLogs($id),
            'corrections' => $this->store->all('SELECT * FROM training_corrections WHERE athleteId = ? ORDER BY id DESC', [$id]),
            'evaluations' => $this->store->all(
                'SELECT e.id, e.weekStart, e.versionNo, e.result, r.title FROM training_evaluations e JOIN routines r ON r.id = e.routineId '
                . 'WHERE r.athleteId = ? ORDER BY e.weekStart DESC, e.versionNo DESC, e.id DESC', [$id],
            ),
        ] + $this->sessionHistory($id);
    }

    protected function readSession(int $id): array
    {
        $row = $this->store->one('SELECT athleteId FROM training_sessions WHERE id = ?', [$id]);
        if (!$row) {
            throw new NotFoundException('No se encontró la sesión.');
        }

        return $this->store->sessions((int)$row['athleteId'], $id)[0];
    }

    protected function sessionDisplay(array $session): void
    {
        $revisions = $this->store->all(
            'SELECT id, versionNo, recordedAt, reason, isVoid, authorId, entries FROM training_revisions WHERE sessionId = ? ORDER BY versionNo DESC',
            [(int)$session['id']],
        );
        $this->set(compact('session', 'revisions'));
        $this->set('recordedTime', TrainingCalendar::fromUtc($session['trainedAt'])->format('d/m/Y H:i'));
        $this->viewBuilder()->setTemplatePath('Training');
    }
}
