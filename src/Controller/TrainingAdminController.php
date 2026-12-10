<?php
declare(strict_types=1);

namespace App\Controller;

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
        $sql = 'SELECT a.id, a.firstName, a.lastName, a.isDemo, t.firstName AS trainerFirst, t.lastName AS trainerLast, '
            . '(SELECT COUNT(*) FROM training_corrections c WHERE c.athleteId = a.id AND c.status = ?) AS pending FROM users a '
            . 'JOIN roles r ON r.id = a.roleId LEFT JOIN trainer_responsibilities tr ON tr.athleteId = a.id '
            . 'LEFT JOIN users t ON t.id = tr.trainerId WHERE r.code = ?';
        $params = ['pending', 'ATHLETE'];
        if (!$includeDemo) {
            $sql .= ' AND a.isDemo = 0';
        }
        if ($unassigned) {
            $sql .= ' AND tr.athleteId IS NULL';
        }
        if ($search !== '') {
            $parts = preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY);
            foreach ($parts as $part) {
                $sql .= ' AND (a.firstName LIKE ? OR a.lastName LIKE ?)';
                $params[] = '%' . $part . '%';
                $params[] = '%' . $part . '%';
            }
        }
        $athletes = $this->store->all($sql . ' ORDER BY tr.athleteId IS NOT NULL, a.lastName, a.firstName', $params);
        $this->set(compact('athletes', 'search', 'includeDemo', 'unassigned'));
    }

    public function athlete(string $id): void
    {
        $this->request->allowMethod(['get']);
        $athlete = $this->store->athlete($this->routeId($id));
        $trainers = $this->store->all('SELECT u.id, u.firstName, u.lastName FROM users u JOIN roles r ON r.id = u.roleId WHERE r.code = ? ORDER BY u.lastName', ['TRAINER']);
        $assignments = $this->store->all(
            'SELECT e.*, t.firstName, t.lastName FROM responsibility_events e JOIN users t ON t.id = e.trainerId '
            . 'WHERE e.athleteId = ? ORDER BY e.id DESC', [(int)$athlete['id']],
        );
        $this->set(compact('athlete', 'trainers', 'assignments') + $this->athleteHistory((int)$id));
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
        try {
            $trainer = TrainingInput::integer($this->request->getData('trainerId'), 1, 2147483647, 'el entrenador');
            $reason = TrainingInput::reason($this->request->getData('reason'));
            $this->store->assignTrainer($this->routeId($id), $trainer, $this->actorId(), $reason, TrainingCalendar::now());
            $this->Flash->success('Responsable actualizado.');
        } catch (DomainException $error) {
            return $this->commandError($error);
        }

        return $this->redirect(['action' => 'athlete', $id]);
    }

    public function evaluation(string $id): void
    {
        $this->request->allowMethod(['get']);
        $evaluation = $this->evaluationRow($this->routeId($id));
        $routine = $this->store->routine((int)$evaluation['routineId']);
        $approval = $this->store->one('SELECT * FROM training_approvals WHERE evaluationId = ?', [(int)$evaluation['id']]);
        $this->set(compact('evaluation', 'routine', 'approval'));
    }

    public function session(string $id): Response
    {
        $this->request->allowMethod(['get']);
        $this->sessionDisplay($this->readSession($this->routeId($id)));

        return $this->render('session');
    }
}
