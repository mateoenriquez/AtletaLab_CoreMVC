<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\AthleteIntake;
use App\Service\EvaluationService;
use App\Service\PlanService;
use App\Service\SessionService;
use App\Service\TrainingCalendar;
use App\Service\TrainingSchedule;
use Cake\Http\Response;
use Cake\Http\Exception\NotFoundException;
use DomainException;

class AthleteController extends TrainingController
{
    protected const AREA_ROLE = 'ATHLETE';

    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $intakes = new AthleteIntake($this->store);
        $intake = $intakes->needsPlan($this->actorId()) ? $intakes->profile($this->actorId()) : null;
        $responsibleId = $intake ? $this->store->athlete($this->actorId())['trainerId'] : null;
        $routines = $this->routineSummaries($this->store->routines($this->actorId(), true));
        $plans = $this->store->latestPlans(array_map('intval', array_column($routines, 'id')));
        $now = TrainingCalendar::now();
        foreach ($routines as &$routine) {
            $items = $plans[(int)$routine['id']]['snapshot']['items'] ?? [];
            $routine['exercises'] = count($items);
            $routine['today'] = count(TrainingSchedule::itemsFor($items, $now));
        }
        unset($routine);
        $this->set(compact('routines', 'intake', 'responsibleId'));
    }

    public function routines(): void
    {
        $this->request->allowMethod(['get']);
        $this->set('routines', $this->routineSummaries($this->store->routines($this->actorId())));
        $this->set('needsInitialPlan', (new AthleteIntake($this->store))->needsPlan($this->actorId()));
    }

    public function routine(string $id): void
    {
        $this->request->allowMethod(['get']);
        $routine = $this->store->routine($this->routeId($id), $this->actorId());
        $plan = $this->store->latestPlan((int)$id);
        $items = $this->exercisePlan($plan['snapshot']['items'] ?? []);
        $now = TrainingCalendar::now();
        $trainsToday = TrainingSchedule::itemsFor($items, $now) !== [];
        $sessions = array_reverse($this->store->sessions($this->actorId(), routineId: (int)$id));
        $personal = (new PlanService($this->store))->isPersonal((int)$id, $this->actorId());
        $returnDue = !$routine['closedAt'] && !$routine['retiredAt']
            && (new EvaluationService($this->store))->returnDue($plan, $now);
        $this->set(compact('routine', 'plan', 'items', 'sessions', 'personal', 'returnDue', 'trainsToday'));
    }

    public function addRoutine(): ?Response
    {
        $this->request->allowMethod(['get', 'post']);

        return $this->routineForm($this->store->athlete($this->actorId()), null, ['action' => 'addRoutine']);
    }

    public function editRoutine(string $id): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        $routine = $this->store->routine($this->routeId($id), $this->actorId());
        if (!(new PlanService($this->store))->isPersonal((int)$id, $this->actorId())) {
            throw new NotFoundException('No se encontró una rutina personal con ese identificador.');
        }

        return $this->routineForm($this->store->athlete($this->actorId()), $routine, ['action' => 'editRoutine', $id]);
    }

    public function capture(string $id): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        $routine = $this->store->routine($this->routeId($id), $this->actorId());
        $service = new SessionService($this->store);
        $now = TrainingCalendar::now();
        $data = $this->request->getData();
        if ($this->request->is('post')) {
            try {
                $status = $service->capture($this->actorId(), (int)$id, $data, $now);
                $this->reportSaved($status);

                return $this->redirect(['action' => 'history']);
            } catch (DomainException $error) {
                $this->validationError($error);
            }
        }
        $historicalOnly = $routine['retiredAt'] !== null || $routine['closedAt'] !== null || $routine['status'] === 'Completada';
        $candidateTime = $data['trainedAt'] ?? $this->request->getQuery('trainedAt');
        $chooseDate = $this->request->is('get') && $candidateTime === null
            && ($historicalOnly || $this->request->getQuery('selectDate') === '1');
        $plan = null;
        $late = false;
        $formError = null;
        if (!$chooseDate) {
            $candidateTime ??= $now->format('Y-m-d\TH:i:s');
            try {
                $trained = TrainingCalendar::sessionInput($candidateTime, $now);
                $late = $trained < TrainingCalendar::week($now);
                if ($historicalOnly && !$late) {
                    throw new DomainException('Elige una fecha de una semana terminada para solicitar un registro de esta rutina.');
                }
                $plan = $service->planFor($routine, $trained);
            } catch (DomainException $error) {
                $formError = $error->getMessage();
            }
        }
        $trainedAt = is_string($candidateTime) ? $candidateTime : '';
        $entries = is_array($data['entries'] ?? null) ? $data['entries'] : [];
        $key = is_string($data['key'] ?? null) && preg_match('/^[a-f0-9]{32}$/D', $data['key']) ? $data['key'] : bin2hex(random_bytes(16));
        $trainerAssigned = !$late || $this->store->athlete($this->actorId())['trainerId'] !== null;
        $this->set(compact('routine', 'plan', 'trainedAt', 'late', 'entries', 'key', 'formError', 'trainerAssigned', 'chooseDate', 'historicalOnly'));

        return null;
    }

    public function history(): void
    {
        $this->request->allowMethod(['get']);
        $this->set($this->athleteHistory($this->actorId()));
    }

    public function session(string $id): Response
    {
        $this->request->allowMethod(['get']);
        $this->sessionDisplay((new SessionService($this->store))->get($this->actorId(), $this->routeId($id)));
        $this->set('sessionBack', ['action' => 'history']);

        return $this->render('session');
    }

    public function correct(string $id): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        $service = new SessionService($this->store);
        $session = $service->get($this->actorId(), $this->routeId($id));
        $now = TrainingCalendar::now();
        $data = $this->request->getData();
        if ($this->request->is('post')) {
            try {
                $status = $service->correct($this->actorId(), (int)$id, $data, $now);
                $this->reportSaved($status);

                return $this->redirect(['action' => 'session', $id]);
            } catch (DomainException $error) {
                $this->validationError($error);
            }
        }
        if ((bool)$session['isVoid']) {
            return $this->commandError(new DomainException('La sesión ya fue anulada. Sus versiones siguen disponibles en el historial.'));
        }
        $trained = TrainingCalendar::fromUtc($session['trainedAt']);
        $items = TrainingSchedule::itemsFor($session['snapshot']['items'], $trained);
        $late = $trained < TrainingCalendar::week($now);
        $entries = is_array($data['entries'] ?? null) ? $data['entries'] : [];
        if (!$this->request->is('post')) {
            foreach ($session['entries'] as $assignmentId => $entry) {
                $entries[$assignmentId] = [
                    'record' => '1', 'rpe' => (string)$entry['rpe'],
                    'sets' => array_map(static fn(array $set): array => [
                        'weight' => number_format($set['weight'] / 100, 2, '.', ''),
                        'reps' => (string)$set['reps'], 'warmup' => $set['warmup'] ? '1' : '0',
                    ], $entry['sets']),
                ];
            }
        }
        $key = is_string($data['key'] ?? null) && preg_match('/^[a-f0-9]{32}$/D', $data['key']) ? $data['key'] : bin2hex(random_bytes(16));
        $trainerAssigned = !$late || $this->store->athlete($this->actorId())['trainerId'] !== null;
        $this->set(compact('session', 'items', 'late', 'entries', 'key', 'trainerAssigned'));

        return null;
    }

    private function reportSaved(string $status): void
    {
        $this->Flash->success(match ($status) {
            'pending' => $this->store->athlete($this->actorId())['trainerId'] !== null
                ? 'Solicitud enviada a tu entrenador.'
                : 'Solicitud guardada. Administración debe asignarte un entrenador para revisarla.',
            'saved' => 'Registro guardado.',
            default => 'La solicitud ya fue revisada.',
        });
    }
}
