<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\AthleteIntake;
use App\Service\TrainingCalendar;
use App\Service\TrainingInput;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use DomainException;

class TrainingAdminController extends TrainingController
{
    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $query = $this->request->getQuery('q');
        $search = is_string($query) ? mb_substr(trim($query), 0, 100) : '';
        $includeDemo = $this->request->getQuery('demo') !== '0';
        $unassigned = $this->request->getQuery('unassigned') === '1';
        $athleteQuery = $this->fetchTable('Users')->find()->disableHydration();
        $athleteQuery->select([
            'id' => 'Users.id', 'firstName' => 'Users.firstName', 'lastName' => 'Users.lastName',
            'isDemo' => 'Users.isDemo', 'trainerFirst' => 't.firstName', 'trainerLast' => 't.lastName',
            'intakeGoal' => 'o.name', 'intakeReviewer' => 'i.reviewedBy', 'responsibleId' => 'tr.trainerId',
            'intakePending' => $athleteQuery->newExpr(
                'NOT EXISTS (SELECT 1 FROM routines p JOIN program_versions v ON v.routineId = p.id WHERE p.athleteId = Users.id)',
            ),
            'pending' => $athleteQuery->newExpr(
                "(SELECT COUNT(*) FROM training_corrections c WHERE c.athleteId = Users.id AND c.status = 'pending')",
            ),
        ])
            ->innerJoin(['r' => 'roles'], ['r.id = Users.roleId'])
            ->leftJoin(['tr' => 'trainer_responsibilities'], ['tr.athleteId = Users.id'])
            ->leftJoin(['t' => 'users'], ['t.id = tr.trainerId'])
            ->leftJoin(['i' => 'athlete_intakes'], ['i.athleteId = Users.id'])
            ->leftJoin(['o' => 'objectives'], ['o.id = i.objectiveId'])
            ->where(['r.code' => 'ATHLETE'])
            ->orderByAsc($athleteQuery->newExpr('tr.athleteId IS NOT NULL'))
            ->orderBy(['Users.lastName' => 'ASC', 'Users.firstName' => 'ASC', 'Users.id' => 'ASC']);
        if (!$includeDemo) {
            $athleteQuery->where(['Users.isDemo' => false]);
        }
        if ($unassigned) {
            $athleteQuery->where(['tr.athleteId IS' => null]);
        }
        if ($search !== '') {
            foreach (preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $part) {
                $term = '%' . $part . '%';
                $athleteQuery->where(['OR' => ['Users.firstName LIKE' => $term, 'Users.lastName LIKE' => $term]]);
            }
        }
        $athletes = $this->paginate($athleteQuery, ['limit' => 20, 'maxLimit' => 20, 'sortableFields' => []]);
        $this->set(compact('athletes', 'search', 'includeDemo', 'unassigned'));
    }

    public function athlete(string $id): void
    {
        $this->request->allowMethod(['get']);
        $this->athleteDetails($this->routeId($id));
    }

    private function athleteDetails(int $id): void
    {
        $athlete = $this->store->athlete($id);
        $intakes = new AthleteIntake($this->store);
        $intake = $intakes->profile($id);
        $needsInitialPlan = $intake !== null && $intakes->needsPlan($id);
        $trainers = $this->store->all('SELECT u.id, u.firstName, u.lastName FROM users u JOIN roles r ON r.id = u.roleId WHERE r.code = ? ORDER BY u.lastName', ['TRAINER']);
        $assignments = $this->store->all(
            'SELECT e.*, t.firstName, t.lastName FROM responsibility_events e JOIN users t ON t.id = e.trainerId '
            . 'WHERE e.athleteId = ? ORDER BY e.id DESC', [$id],
        );
        $this->set(compact('athlete', 'trainers', 'assignments', 'intake', 'needsInitialPlan') + $this->athleteHistory($id));
    }

    public function addRoutine(): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        $requested = $this->request->getQuery('athlete');
        if ($requested !== null) {
            $id = $this->positiveId($requested) ?? throw new NotFoundException('No se encontró el atleta.');

            return $this->routineForm($this->store->athlete($id), null, ['action' => 'addRoutine', '?' => ['athlete' => $id]]);
        }
        if ($this->request->is('post')) {
            return $this->commandError(new DomainException('Selecciona el atleta de la nueva rutina.'));
        }

        return $this->chooseRoutineAthlete($this->store->all(
            'SELECT u.id, u.firstName, u.lastName, u.isDemo FROM users u JOIN roles r ON r.id = u.roleId WHERE r.code = ? '
            . 'ORDER BY u.lastName, u.firstName, u.id', ['ATHLETE'],
        ));
    }

    public function editRoutine(string $id): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        $routine = $this->store->routine($this->routeId($id));

        return $this->routineForm($this->store->athlete((int)$routine['athleteId']), $routine, ['action' => 'editRoutine', $id]);
    }

    public function assign(string $id): Response
    {
        $this->request->allowMethod(['post']);
        $athleteId = $this->routeId($id);
        try {
            $trainer = TrainingInput::integer($this->request->getData('trainerId'), 1, 2147483647, 'el entrenador');
            $reason = TrainingInput::reason($this->request->getData('reason'));
            $this->store->assignTrainer($athleteId, $trainer, $this->actorId(), $reason, TrainingCalendar::now());
            $this->Flash->success('Responsable actualizado.');
        } catch (DomainException $error) {
            $this->validationError($error);
            $this->athleteDetails($athleteId);

            return $this->render('athlete');
        }

        return $this->redirect(['action' => 'athlete', $id]);
    }

    public function evaluation(string $id): void
    {
        $this->request->allowMethod(['get']);
        $evaluation = $this->evaluationRow($this->routeId($id));
        $routine = $this->store->routine((int)$evaluation['routineId']);
        $approval = $this->store->one('SELECT * FROM training_approvals WHERE evaluationId = ?', [(int)$evaluation['id']]);
        $reviewed = $this->store->one('SELECT note FROM training_attention WHERE evaluationId = ?', [(int)$evaluation['id']]);
        $recommendations = $this->evaluationRecommendations($routine, $evaluation['result']);
        $this->set(compact('evaluation', 'routine', 'approval', 'reviewed', 'recommendations'));
    }

    public function session(string $id): Response
    {
        $this->request->allowMethod(['get']);
        $session = $this->readSession($this->routeId($id));
        $this->sessionDisplay($session);
        $this->set('sessionBack', ['action' => 'athlete', $session['athleteId']]);
        $this->set('sessionBackLabel', 'Seguimiento del atleta');

        return $this->render('session');
    }
}
