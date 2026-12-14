<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\AccountCodes;
use App\Service\AccountMail;
use App\Service\AccountPhotos;
use App\Service\ProfilePhoto;
use App\Service\TrainingStore;
use Cake\Http\Response;
use Cake\Log\Log;
use DomainException;
use Throwable;

final class AccountController extends AppController
{
    public function index(): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        $role = $this->currentUser->role->code;
        if ($role !== 'ADMIN') {
            $this->viewBuilder()->setLayout('training');
            $this->set('area', $role);
        }
        $session = $this->request->getSession();
        $pending = (array)$session->read('Account.change');
        $userId = (int)$this->currentUser->id;
        $email = (string)$this->currentUser->email;
        $mailMode = AccountMail::mode();
        if ($this->request->is('post')) {
            try {
                $store = new TrainingStore();
                $codes = new AccountCodes($store);
                $intent = $this->request->getData('intent');
                if ($intent === 'uploadPhoto' || $intent === 'removePhoto') {
                    $png = $intent === 'uploadPhoto'
                        ? ProfilePhoto::normalize($this->request->getUploadedFile('profilePhoto'))
                        : null;
                    (new AccountPhotos($store->db))->replace($userId, $png);
                    $this->Flash->success($png === null ? 'Foto eliminada. Ahora se muestra la inicial de tu nombre.' : 'Foto de perfil actualizada.');
                } elseif ($intent === 'username') {
                    $this->changeUsername($store, $userId);
                    $this->Flash->success('Nombre de usuario actualizado.');
                } elseif ($intent === 'request' && $mailMode !== 'disabled') {
                    $selector = $codes->issue($userId, $email, 'change');
                    if ($selector === null) {
                        throw new DomainException('Espera un minuto antes de pedir otro código.');
                    }
                    $session->write('Account.change', ['userId' => $userId, 'email' => $email, 'selector' => $selector]);
                    $this->Flash->success($mailMode === 'local' ? 'Código disponible en la bandeja local.' : 'Enviamos un código a tu correo.');
                } elseif ($intent === 'confirm' && $mailMode !== 'disabled') {
                    $password = $this->password();
                    if (($pending['userId'] ?? null) !== $userId || ($pending['email'] ?? null) !== $email
                        || !$codes->changePassword($userId, $email, 'change', $pending['selector'], $this->code(), $password)) {
                        throw new DomainException('El código es incorrecto, venció o ya se usó. Puedes pedir otro.');
                    }
                    $session->delete('Account.change');
                    $this->Flash->success('Contraseña actualizada.');

                    return $this->signInAgain();
                } else {
                    throw new DomainException('Selecciona una acción válida.');
                }

                return $this->redirect(['action' => 'index']);
            } catch (DomainException $error) {
                $this->failed($error->getMessage());
            } catch (Throwable $error) {
                Log::warning('No se pudo completar la actualización de cuenta (' . $error::class . ').');
                $this->failed('No pudimos completar el cambio. Intenta de nuevo en unos minutos.');
            }
        }
        $this->set('sent', ($pending['userId'] ?? null) === $userId && ($pending['email'] ?? null) === $email);
        $this->set(['mailMode' => $mailMode, 'photoFormats' => ProfilePhoto::supportedFormats()]);

        return null;
    }

    public function photo(): Response
    {
        $this->request->allowMethod(['get']);
        $png = $this->currentUser->get('avatarPhotoVersion') === null
            ? null
            : (new AccountPhotos((new TrainingStore())->db))->read((int)$this->currentUser->id);
        if ($png === null) {
            return $this->response->withStatus(404);
        }

        return $this->response->withType('png')
            ->withHeader('Cross-Origin-Resource-Policy', 'same-origin')
            ->withStringBody($png);
    }

    public function recover(): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        $this->viewBuilder()->setLayout('login');
        $session = $this->request->getSession();
        $mailMode = AccountMail::mode();
        if ($this->request->is('post')) {
            $intent = $this->request->getData('intent');
            if ($intent === 'request' && $mailMode !== 'disabled') {
                $input = $this->request->getData('email');
                if (!is_string($input) || strlen($input) > 200 || !filter_var(trim($input), FILTER_VALIDATE_EMAIL)) {
                    $this->failed('Introduce un correo electrónico válido.');
                } else {
                    $email = mb_strtolower(trim($input));
                    $previous = (array)$session->read('Account.reset');
                    $user = null;
                    $selector = null;
                    try {
                        $store = new TrainingStore();
                        $user = $store->one('SELECT u.id, u.email FROM users u JOIN roles r ON r.id = u.roleId WHERE u.email = ? AND r.code IN (?, ?, ?)', [$email, ...array_keys(self::ROLE_LANDING)]);
                        if ($user) {
                            $selector = (new AccountCodes($store))->issue((int)$user['id'], $user['email'], 'reset');
                        }
                    } catch (Throwable $error) {
                        Log::warning('No se pudo entregar un código de recuperación (' . $error::class . ').');
                    }
                    if ($selector !== null || ($previous['email'] ?? null) !== $email) {
                        $session->write('Account.reset', ['userId' => (int)($user['id'] ?? 0), 'email' => $email,
                            'deliveryEmail' => $user['email'] ?? $email, 'selector' => $selector ?? '']);
                    }
                    $this->Flash->success('Si el correo está registrado, tendrás un código de recuperación.');

                    return $this->redirect(['action' => 'recover']);
                }
            } elseif ($intent === 'confirm' && $mailMode !== 'disabled') {
                try {
                    $pending = (array)$session->read('Account.reset');
                    $password = $this->password();
                    $code = $this->code();
                    $codes = new AccountCodes(new TrainingStore());
                    if (empty($pending['userId']) || !$codes->changePassword(
                        $pending['userId'], $pending['deliveryEmail'] ?? $pending['email'], 'reset', $pending['selector'], $code, $password,
                    )) {
                        throw new DomainException('El código es incorrecto, venció o ya se usó. Puedes pedir otro.');
                    }
                    $session->delete('Account.reset');
                    $this->Flash->success('Contraseña actualizada. Ya puedes entrar con la nueva contraseña.');

                    return $this->signInAgain();
                } catch (DomainException $error) {
                    $this->failed($error->getMessage());
                } catch (Throwable $error) {
                    Log::warning('No se pudo completar la recuperación de cuenta (' . $error::class . ').');
                    $this->failed('No pudimos completar el cambio. Intenta de nuevo en unos minutos.');
                }
            }
        }
        $this->set('email', $session->read('Account.reset.email'));
        $this->set(compact('mailMode'));

        return null;
    }

    private function changeUsername(TrainingStore $store, int $userId): void
    {
        $username = $this->request->getData('username');
        if (!is_string($username)) {
            throw new DomainException('Introduce un nombre de usuario válido.');
        }
        $username = strtolower(trim($username));
        if (!preg_match('/^[a-z0-9][a-z0-9._-]{2,29}$/D', $username)) {
            throw new DomainException('Usa entre 3 y 30 caracteres: letras, números, punto, guion o guion bajo.');
        }
        if ($store->one('SELECT id FROM users WHERE username = ? AND id <> ?', [$username, $userId])) {
            throw new DomainException('Ese nombre de usuario ya está en uso.');
        }
        $store->db->update('users', ['username' => $username], ['id' => $userId]);
    }

    private function password(): string
    {
        $password = $this->request->getData('newPassword');
        if (!is_string($password) || mb_strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
            throw new DomainException('La contraseña debe tener al menos 12 caracteres y hasta 72 bytes.');
        }
        if ($password !== $this->request->getData('confirmPassword')) {
            throw new DomainException('Las contraseñas deben coincidir.');
        }

        return $password;
    }

    private function code(): string
    {
        $code = $this->request->getData('code');
        if (!is_string($code) || !preg_match('/^\d{6}$/D', $code)) {
            throw new DomainException('Introduce el código de seis cifras.');
        }

        return $code;
    }

    private function failed(string $message): void
    {
        $this->Flash->error($message);
        $this->setResponse($this->getResponse()->withStatus(422));
    }

    private function signInAgain(): Response
    {
        $this->Authentication->logout();
        $this->request->getSession()->renew();

        return $this->redirect(['controller' => 'Users', 'action' => 'login']);
    }
}
