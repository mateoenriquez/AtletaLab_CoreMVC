<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Table\RoutinesTable;
use App\Service\ExerciseCatalog;
use App\Service\PlanService;
use App\Service\TrainingCalendar;
use App\Service\TrainingStore;
use Cake\Http\Response;
use Cake\ORM\Query\SelectQuery;

class RoutinesController extends AdminController
{
    protected const READ_ONLY = true;
    protected const CAN_RETIRE = true;

    public function index(): void
    {
        parent::index();
        $this->set('createUrl', ['controller' => 'TrainingAdmin', 'action' => 'addRoutine']);
    }

    public function view(string $id): void
    {
        parent::view($id);
        $store = new TrainingStore();
        $routine = $store->routine((int)$id);
        $plan = $store->latestPlan((int)$id);
        $items = (new ExerciseCatalog($store))->forPlan($plan['snapshot']['items'] ?? []);
        $editable = !$routine['retiredAt'] && !$routine['closedAt'] && $routine['status'] !== 'Completada'
            && ($plan['snapshot']['phase'] ?? '') !== 'deload';
        $editUrl = $editable ? ['controller' => 'TrainingAdmin', 'action' => 'editRoutine', $id] : null;
        $this->set(compact('plan', 'items', 'editUrl'));
    }

    public function delete(string $id): Response
    {
        $this->request->allowMethod(['post', 'delete']);
        try {
            (new PlanService(new TrainingStore()))->retire(
                $this->routeId($id), (int)$this->currentUser->id, null,
                $this->request->getData('reason') ?? 'Retiro administrativo de la rutina', TrainingCalendar::now(),
            );
            $this->Flash->success('Rutina retirada. Su historial sigue disponible.');
        } catch (\DomainException $error) {
            $this->Flash->error($error->getMessage());
        }

        return $this->redirect(['action' => 'view', $id]);
    }

    protected function filterIndex(SelectQuery $query): void
    {
        if ($this->request->getQuery('scope') === 'open') {
            $query->where(['Routines.status !=' => 'Completada', 'Routines.closedAt IS' => null, 'Routines.retiredAt IS' => null]);
        }
        if ($this->request->getQuery('demo') === '0') {
            $query->where(['Routines.isDemo' => false]);
        }
        $this->set('fixedIndexFilters', array_intersect_key($this->request->getQuery(), array_flip(['scope', 'demo'])));
        $status = $this->request->getQuery('status');
        if ($status === 'Retirada') {
            $query->where(['Routines.retiredAt IS NOT' => null]);
        } elseif ($status === 'Cerrada') {
            $query->where(['Routines.retiredAt IS' => null, 'Routines.closedAt IS NOT' => null, 'Routines.status !=' => 'Completada']);
        } elseif (in_array($status, RoutinesTable::STATUSES, true)) {
            $query->where(['Routines.retiredAt IS' => null, 'Routines.status' => $status]);
            if ($status !== 'Completada') {
                $query->where(['Routines.closedAt IS' => null]);
            }
        }
        $archetype = $this->positiveId($this->request->getQuery('archetype'));
        if ($archetype !== null) {
            $query->where(['Athletes.archetypeId' => $archetype]);
        }
        $statuses = [...RoutinesTable::STATUSES, 'Cerrada', 'Retirada'];
        $this->set('indexFilters', [
            'status' => ['label' => 'Estado', 'options' => array_combine($statuses, $statuses)],
            'archetype' => ['label' => 'Arquetipo', 'options' => $this->fetchTable('Archetypes')->find('list')->orderBy(['name' => 'ASC'])->toArray()],
        ]);
    }
}
