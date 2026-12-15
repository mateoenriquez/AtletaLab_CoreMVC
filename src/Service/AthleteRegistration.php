<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Table\UsersTable;
use Cake\Core\Configure;
use Cake\Database\Driver\Mysql;
use Cake\Utility\Security;
use DomainException;

final class AthleteRegistration
{
    private const COOLDOWN = 60;
    private const VALID_SECONDS = 600;
    private const MAX_ATTEMPTS = 5;

    public function __construct(private readonly TrainingStore $store, private readonly UsersTable $users)
    {
    }

    public function objectives(): array
    {
        return array_column($this->store->all('SELECT id, name FROM objectives ORDER BY name'), 'name', 'id');
    }

    public function start(array $input, array $previous): array
    {
        $experience = TrainingInput::integer($input['experienceMonths'] ?? null, 0, 900, 'los meses de experiencia');
        $frequency = TrainingInput::integer($input['weeklySessions'] ?? null, 0, 14, 'las sesiones semanales');
        $objectiveId = TrainingInput::integer($input['objectiveId'] ?? null, 1, 2147483647, 'el objetivo');
        $objective = $this->store->one('SELECT name FROM objectives WHERE id = ?', [$objectiveId]);
        if (!$objective) {
            throw new DomainException('Selecciona un objetivo de entrenamiento válido.');
        }
        $code = $this->archetypeCode($experience, $frequency);
        $archetype = $this->store->one('SELECT id, name FROM archetypes WHERE code = ?', [$code]);
        $role = $this->store->one('SELECT id FROM roles WHERE code = ?', ['ATHLETE']);
        if (!$archetype || !$role) {
            throw new DomainException('El registro de atletas no está disponible en este momento.');
        }

        $password = $input['password'] ?? null;
        if (!is_string($password) || $password !== ($input['confirmPassword'] ?? null)) {
            throw new DomainException('Escribe la misma contraseña en ambos campos.');
        }
        $email = mb_strtolower(TrainingInput::text($input['email'] ?? null, 200, 'el correo'));
        $user = [
            'email' => $email,
            'firstName' => TrainingInput::text($input['firstName'] ?? null, 50, 'el nombre'),
            'lastName' => TrainingInput::text($input['lastName'] ?? null, 50, 'el apellido'),
            'birthDate' => $input['birthDate'] ?? null,
            'password' => $password,
            'roleId' => (int)$role['id'],
            'archetypeId' => (int)$archetype['id'],
        ];
        $errors = $this->users->getValidator()->validate($user, true);
        if ($errors) {
            $fieldErrors = reset($errors);
            throw new DomainException((string)reset($fieldErrors));
        }
        $payload = [
            'email' => $email, 'firstName' => $user['firstName'], 'lastName' => $user['lastName'],
            'birthDate' => $user['birthDate'], 'passwordHash' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
            'archetypeId' => $user['archetypeId'], 'objectiveId' => $objectiveId,
            'experienceMonths' => $experience, 'weeklySessions' => $frequency,
        ];
        $now = time();
        $this->store->db->delete('athlete_registrations', ['expiresAt <' => $now - 86400]);
        $selector = $this->store->db->transactional(function () use ($email, $payload, $previous, $now): string {
            $pending = $this->lockPending($email);
            if ($this->store->one('SELECT id FROM users WHERE email = ?', [$email])) {
                return '';
            }
            if ($pending && $now - (int)$pending['issuedAt'] < self::COOLDOWN) {
                if ($email !== ($previous['email'] ?? null) || ($previous['selector'] ?? null) !== $pending['selector']) {
                    return '';
                }
                $this->store->db->update('athlete_registrations', $payload, ['email' => $email]);

                return $pending['selector'];
            }

            return $this->sendCode($email, $payload, $pending !== null, $now);
        });
        $level = match ($code) {
            'INICIAL' => 'Principiante',
            'INTERMEDIO' => 'Intermedio',
            'AVANZADO' => 'Avanzado',
        };

        return [
            'email' => $email, 'selector' => $selector,
            'archetype' => $level . ' · ' . $archetype['name'], 'objective' => $objective['name'],
        ];
    }

    public function resend(string $email, string $selector): string
    {
        return $this->store->db->transactional(function () use ($email, $selector): string {
            $pending = $this->lockPending($email);
            $now = time();
            if (!$pending || !hash_equals($pending['selector'], $selector) || $now - (int)$pending['issuedAt'] < self::COOLDOWN) {
                return $selector;
            }
            if ($this->store->one('SELECT id FROM users WHERE email = ?', [$email])) {
                return '';
            }

            return $this->sendCode($email, [], true, $now);
        });
    }

    public function verify(string $email, string $selector, string $code): bool
    {
        return $this->store->db->transactional(function () use ($email, $selector, $code): int {
            $pending = $this->lockPending($email);
            if (!$pending || !hash_equals($pending['selector'], $selector)
                || (int)$pending['expiresAt'] <= time() || (int)$pending['attempts'] >= self::MAX_ATTEMPTS) {
                return 0;
            }
            if (!hash_equals($pending['codeDigest'], $this->digest($selector, $code))) {
                $this->store->db->update('athlete_registrations', ['attempts' => (int)$pending['attempts'] + 1], ['email' => $email]);

                return 0;
            }
            $role = $this->store->one('SELECT id FROM roles WHERE code = ?', ['ATHLETE']);
            if (!$role || $this->store->one('SELECT id FROM users WHERE email = ?', [$email])) {
                return 0;
            }
            $demo = Configure::read('AtletaLab.registrationDemo', false) && AccountMail::mode() === 'local'
                && str_ends_with($email, '@atletalab.test');
            $athleteId = $this->store->insert('users', [
                'email' => $email, 'firstName' => $pending['firstName'], 'lastName' => $pending['lastName'],
                'birthDate' => $pending['birthDate'], 'password' => $pending['passwordHash'],
                'roleId' => (int)$role['id'], 'archetypeId' => (int)$pending['archetypeId'], 'isDemo' => $demo,
            ]);
            $this->store->db->insert('athlete_intakes', [
                'athleteId' => $athleteId, 'archetypeId' => (int)$pending['archetypeId'], 'objectiveId' => (int)$pending['objectiveId'],
                'experienceMonths' => (int)$pending['experienceMonths'], 'weeklySessions' => (int)$pending['weeklySessions'],
                'registeredAt' => TrainingCalendar::utc(TrainingCalendar::now()),
            ]);
            $this->store->db->delete('athlete_registrations', ['email' => $email]);

            return 1;
        }) === 1;
    }

    private function sendCode(string $email, array $payload, bool $replace, int $now): string
    {
        $selector = bin2hex(random_bytes(16));
        $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAt = $now + self::VALID_SECONDS;
        $pending = $payload + [
            'selector' => $selector, 'codeDigest' => $this->digest($selector, $code),
            'issuedAt' => $now, 'expiresAt' => $expiresAt, 'attempts' => 0,
        ];
        if ($replace) {
            $this->store->db->update('athlete_registrations', $pending, ['email' => $email]);
        } else {
            $this->store->db->insert('athlete_registrations', $pending);
        }
        AccountMail::send($email, 'register', $code, $expiresAt);

        return $selector;
    }

    private function lockPending(string $email): ?array
    {
        $lock = $this->store->db->getDriver() instanceof Mysql ? ' FOR UPDATE' : '';

        return $this->store->one('SELECT * FROM athlete_registrations WHERE email = ?' . $lock, [$email]);
    }

    private function digest(string $selector, string $code): string
    {
        return hash_hmac('sha256', 'register:' . $selector . ':' . $code, Security::getSalt());
    }

    private function archetypeCode(int $experience, int $frequency): string
    {
        if ($experience < 6 || $frequency < 2) {
            return 'INICIAL';
        }

        return $experience >= 24 && $frequency >= 3 ? 'AVANZADO' : 'INTERMEDIO';
    }
}
