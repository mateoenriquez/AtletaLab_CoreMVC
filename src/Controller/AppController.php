<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Controller\Controller;
use Cake\Event\EventInterface;
use Cake\Http\Exception\ForbiddenException;
use Cake\Http\Response;
use Cake\Http\Exception\NotFoundException;
use Cake\Datasource\EntityInterface;

class AppController extends Controller
{
    protected const AREA_ROLE = 'ADMIN';
    protected EntityInterface $currentUser;

    protected const ROLE_LANDING = [
        'ADMIN' => 'Dashboard', 'TRAINER' => 'Trainer', 'ATHLETE' => 'Athlete',
    ];

    public function initialize(): void
    {
        parent::initialize();
        $this->loadComponent('Flash');
        $this->loadComponent('Authentication.Authentication', ['requireIdentity' => false]);
    }

    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);
        $action = $this->request->getParam('action');
        if (($this->getName() === 'Users' && $action === 'login') || ($this->getName() === 'Account' && $action === 'recover')
            || ($this->getName() === 'Registration' && in_array($action, ['index', 'verify'], true))) {
            return;
        }
        $identity = $this->Authentication->getIdentity();
        if (!$identity) {
            if ($this->request->accepts('application/json')) {
                $event->setResult($this->json(['error' => 'Tu sesión ha caducado. Inicia sesión de nuevo.'], 401));
                $event->stopPropagation();

                return;
            }

            $event->setResult($this->redirect(['controller' => 'Users', 'action' => 'login']));
            $event->stopPropagation();

            return;
        }
        // Releer el rol en cada petición revoca inmediatamente los permisos retirados.
        $currentUser = $this->fetchTable('Users')->find()->contain(['Roles'])->where(['Users.id' => $identity->getIdentifier()])->first();
        $role = $currentUser?->role?->code ?? '';
        $shared = ($this->getName() === 'Users' && $action === 'logout')
            || ($this->getName() === 'Account' && in_array($action, ['index', 'photo'], true));
        $valid = isset(self::ROLE_LANDING[$role]) && $this->credentialsMatch($currentUser);
        if (!$valid || (!$shared && $role !== static::AREA_ROLE)) {
            if (!$valid) {
                $this->Authentication->logout();
                $event->setResult($this->request->accepts('application/json')
                    ? $this->json(['error' => 'Tu sesión ha caducado. Inicia sesión de nuevo.'], 401)
                    : $this->redirect(['controller' => 'Users', 'action' => 'login']));
                $event->stopPropagation();

                return;
            }
            $message = 'Tu rol no tiene acceso a esta sección.';
            if ($this->request->accepts('application/json')) {
                $event->setResult($this->json(['error' => $message], 403));
                $event->stopPropagation();

                return;
            }
            throw new ForbiddenException($message);
        }
        $this->currentUser = $currentUser;
        $this->set('currentUser', $currentUser);

    }

    protected function credentialsMatch(?EntityInterface $user): bool
    {
        $identity = $this->Authentication->getIdentity();

        return $user !== null && $identity !== null && (int)$user->get('credentialVersion') === (int)$identity->get('credentialVersion');
    }

    protected function routeId(string $value): int
    {
        return $this->positiveId($value) ?? throw new NotFoundException('El registro no existe.');
    }

    protected function json(array $data, int $status = 200): Response
    {
        return $this->response->withStatus($status)->withType('application/json')
            ->withStringBody(json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }

    protected function positiveId(mixed $value): ?int
    {
        if ((!is_string($value) && !is_int($value)) || !preg_match('/^[1-9]\d{0,9}$/D', (string)$value) || (float)$value > 2147483647) {
            return null;
        }

        return (int)$value;
    }
}
