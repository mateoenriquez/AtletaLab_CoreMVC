<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Application;
use App\Service\AccountMail;
use App\Service\TrainingStore;
use App\Test\Support\TestDatabase;
use Cake\Core\Configure;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

final class RegistrationFlowTest extends TestCase
{
    use IntegrationTestTrait;

    private const EMAIL = 'registro-phpunit@atletalab.test';
    private const PASSWORD = 'Registro-pruebas-2026';
    private array $environment = [];
    private bool $registrationDemo;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['APP_FULL_BASE_URL' => 'http://127.0.0.1:8765', 'MAIL_MODE' => 'local'] as $name => $value) {
            $this->environment[$name] = getenv($name);
            putenv($name . '=' . $value);
        }
        $this->registrationDemo = (bool)Configure::read('AtletaLab.registrationDemo');
        Configure::write('AtletaLab.registrationDemo', false);
        TestDatabase::reset();
        $this->configApplication(Application::class, [CONFIG]);
        $this->enableCsrfToken();
    }

    protected function tearDown(): void
    {
        foreach ($this->environment as $name => $value) {
            putenv($value === false ? $name : $name . '=' . $value);
        }
        Configure::write('AtletaLab.registrationDemo', $this->registrationDemo);
        $path = AccountMail::messagePath(self::EMAIL, 'register');
        if (is_file($path)) {
            unlink($path);
        }
        parent::tearDown();
    }

    public function testCreatesOnlyAnAthleteAfterVerifyingEmailInTheSameSession(): void
    {
        $this->get('/users/login');
        $this->assertResponseContains('href="/registro"');
        $this->get('/registro');
        $this->assertResponseOk();
        $this->assertResponseContains('Evaluación inicial');
        $this->assertResponseNotContains('name="roleId"');
        $this->post('/registro', $this->form() + ['roleId' => '1', 'isDemo' => '1', 'archetypeId' => '3']);
        $this->assertRedirect('/registro/verificar');
        $this->assertSession('Intermedio · Progresión sostenida', 'Registration.pending.archetype');
        $store = new TrainingStore();
        $this->assertNull($store->one('SELECT id FROM users WHERE email = ?', [self::EMAIL]));
        $pending = $this->pending();
        $code = $this->mailCode();
        $this->assertNotSame($code, $pending['codeDigest']);
        $this->assertTrue(password_verify(self::PASSWORD, $pending['passwordHash']));
        $this->post('/registro/verificar', ['intent' => 'verify', 'code' => $code]);
        $this->assertRedirect('/registro');
        $this->assertNull($store->one('SELECT id FROM users WHERE email = ?', [self::EMAIL]));

        $this->restoreChallenge($pending['selector']);
        $wrong = $code === '000000' ? '111111' : '000000';
        $this->post('/registro/verificar', ['intent' => 'verify', 'code' => $wrong]);
        $this->assertResponseCode(422);
        $this->assertSame(1, (int)$this->pending()['attempts']);
        $this->post('/registro/verificar', ['intent' => 'verify', 'code' => $code]);
        $this->assertRedirect('/users/login');
        $user = $store->one('SELECT id, roleId, isDemo, archetypeId FROM users WHERE email = ?', [self::EMAIL]);
        $this->assertSame(3, (int)$user['roleId']);
        $this->assertSame(0, (int)$user['isDemo']);
        $this->assertSame(2, (int)$user['archetypeId']);
        $profile = $store->one('SELECT * FROM athlete_intakes WHERE athleteId = ?', [(int)$user['id']]);
        $this->assertSame(2, (int)$profile['archetypeId']);
        $this->assertSame(2, (int)$profile['objectiveId']);
        $this->assertSame(12, (int)$profile['experienceMonths']);
        $this->assertSame(3, (int)$profile['weeklySessions']);
        $this->assertNull($profile['reviewedBy']);
        $this->assertNull($store->one('SELECT selector FROM athlete_registrations WHERE email = ?', [self::EMAIL]));
        $this->post('/registro/verificar', ['intent' => 'verify', 'code' => $code]);
        $this->assertResponseCode(422);
        $this->post('/users/login', ['email' => self::EMAIL, 'password' => self::PASSWORD]);
        $this->assertRedirect('/athlete');
    }

    public function testValidationAndExistingEmailsCannotOpenARegistration(): void
    {
        $this->post('/registro', array_replace($this->form(), ['birthDate' => '2020-01-01']));
        $this->assertResponseCode(422);
        $this->assertResponseContains('12 años');
        $this->assertResponseNotContains(self::PASSWORD);
        $this->post('/registro', array_replace($this->form(), ['objectiveId' => '999999']));
        $this->assertResponseCode(422);
        $store = new TrainingStore();
        $this->assertNull($store->one('SELECT selector FROM athlete_registrations WHERE email = ?', [self::EMAIL]));
        $this->post('/registro', array_replace($this->form(), ['email' => 'admin@atletalab.test']));
        $this->assertRedirect('/registro/verificar');
        $this->assertNull($store->one('SELECT selector FROM athlete_registrations WHERE email = ?', ['admin@atletalab.test']));
        $this->assertSame('*', $store->one('SELECT password FROM users WHERE id = ?', [1])['password']);
    }

    public function testResendPreservesCooldownAndReplacesAnExpiredCode(): void
    {
        Configure::write('AtletaLab.registrationDemo', true);
        $this->post('/registro', $this->form());
        $this->assertRedirect('/registro/verificar');
        $old = $this->pending();
        $this->restoreChallenge($old['selector']);
        $this->post('/registro/verificar', ['intent' => 'resend']);
        $this->assertRedirect('/registro/verificar');
        $this->assertSame($old['selector'], $this->pending()['selector']);
        $store = new TrainingStore();
        $store->db->update('athlete_registrations', ['issuedAt' => time() - 601, 'expiresAt' => time() - 1], ['email' => self::EMAIL]);
        $this->post('/registro/verificar', ['intent' => 'verify', 'code' => $this->mailCode()]);
        $this->assertResponseCode(422);
        $this->post('/registro/verificar', ['intent' => 'resend']);
        $this->assertRedirect('/registro/verificar');
        $new = $this->pending();
        $this->assertNotSame($old['selector'], $new['selector']);
        $this->post('/registro/verificar', ['intent' => 'verify', 'code' => $this->mailCode()]);
        $this->assertResponseCode(422);
        $this->restoreChallenge($new['selector']);
        $this->post('/registro/verificar', ['intent' => 'verify', 'code' => $this->mailCode()]);
        $this->assertRedirect('/users/login');
        $this->assertSame(1, (int)$store->one('SELECT isDemo FROM users WHERE email = ?', [self::EMAIL])['isDemo']);
    }

    private function form(): array
    {
        return [
            'email' => self::EMAIL, 'firstName' => 'Andrea', 'lastName' => 'Prueba',
            'birthDate' => '2000-01-01', 'experienceMonths' => '12', 'weeklySessions' => '3', 'objectiveId' => '2',
            'password' => self::PASSWORD, 'confirmPassword' => self::PASSWORD,
        ];
    }

    private function pending(): array
    {
        $row = (new TrainingStore())->one('SELECT * FROM athlete_registrations WHERE email = ?', [self::EMAIL]);
        $this->assertNotNull($row);

        return $row;
    }

    private function restoreChallenge(string $selector): void
    {
        $this->session(['Registration' => ['pending' => [
            'email' => self::EMAIL, 'selector' => $selector, 'archetype' => 'Progresión sostenida', 'objective' => 'Hipertrofia muscular',
        ]]]);
    }

    private function mailCode(): string
    {
        $path = AccountMail::messagePath(self::EMAIL, 'register');
        $this->assertFileExists($path);
        $message = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(1, preg_match('/\b\d{6}\b/', $message['body'], $matches));

        return $matches[0];
    }
}
