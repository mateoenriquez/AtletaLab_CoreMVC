<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\AccountMail;
use App\Service\AthleteRegistration;
use App\Service\TrainingStore;
use Cake\Http\Response;
use Cake\Log\Log;
use DomainException;
use Throwable;

final class RegistrationController extends AppController
{
    private const PENDING = 'Registration.pending';

    public function index(): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        $this->viewBuilder()->setLayout('login');
        $mailMode = AccountMail::mode();
        $registration = $this->registration();
        $session = $this->request->getSession();
        $form = [];
        if ($this->request->is('post') && $mailMode !== 'disabled') {
            $input = (array)$this->request->getData();
            foreach (['firstName', 'lastName', 'birthDate', 'email', 'experienceMonths', 'weeklySessions', 'objectiveId'] as $field) {
                $value = $input[$field] ?? '';
                $form[$field] = is_scalar($value) ? (string)$value : '';
            }
            try {
                $pending = $registration->start($input, (array)$session->read(self::PENDING));
                $session->write(self::PENDING, $pending);

                return $this->redirect(['action' => 'verify']);
            } catch (DomainException $error) {
                $this->failed($error->getMessage());
            } catch (Throwable $error) {
                Log::warning('No se pudo iniciar un registro de atleta (' . $error::class . ').');
                $this->failed('No pudimos iniciar el registro. Intenta de nuevo en unos minutos.');
            }
        }
        $objectives = $mailMode === 'disabled' ? [] : $registration->objectives();
        $this->set(compact('objectives', 'mailMode', 'form'));

        return null;
    }

    public function verify(): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        $this->viewBuilder()->setLayout('login');
        $session = $this->request->getSession();
        $pending = (array)$session->read(self::PENDING);
        $mailMode = AccountMail::mode();
        if (!isset($pending['email'], $pending['selector'])) {
            return $this->redirect(['action' => 'index']);
        }
        if ($this->request->is('post')) {
            try {
                $registration = $this->registration();
                $intent = $this->request->getData('intent');
                if ($intent === 'resend' && $mailMode !== 'disabled') {
                    $pending['selector'] = $registration->resend($pending['email'], $pending['selector']);
                    $session->write(self::PENDING, $pending);
                    $this->Flash->success('Si el correo está disponible y pasó un minuto, tendrás un código nuevo.');

                    return $this->redirect(['action' => 'verify']);
                }
                $code = $this->request->getData('code');
                if ($intent !== 'verify' || !is_string($code) || preg_match('/^\d{6}$/D', $code) !== 1
                    || !$registration->verify($pending['email'], $pending['selector'], $code)) {
                    throw new DomainException('El código es incorrecto, venció o ya se usó. Puedes solicitar otro.');
                }
                $session->delete(self::PENDING);
                $this->Flash->success('Correo verificado. Ya puedes iniciar sesión como atleta.');

                return $this->redirect(['controller' => 'Users', 'action' => 'login']);
            } catch (DomainException $error) {
                $this->failed($error->getMessage());
            } catch (Throwable $error) {
                Log::warning('No se pudo verificar un registro de atleta (' . $error::class . ').');
                $this->failed('No pudimos verificar el registro. Intenta de nuevo en unos minutos.');
            }
        }
        $this->set(compact('pending', 'mailMode'));

        return null;
    }

    private function registration(): AthleteRegistration
    {
        return new AthleteRegistration(new TrainingStore(), $this->fetchTable('Users'));
    }

    private function failed(string $message): void
    {
        $this->setResponse($this->getResponse()->withStatus(422));
        $this->Flash->error($message);
    }
}
