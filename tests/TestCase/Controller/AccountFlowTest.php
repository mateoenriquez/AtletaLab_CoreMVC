<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Application;
use App\Service\AccountMail;
use App\Service\TrainingStore;
use App\Test\Support\TestDatabase;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

final class AccountFlowTest extends TestCase
{
    use IntegrationTestTrait;

    private const EMAIL = 'flujo-correo-phpunit@atletalab.test';
    private array $environment = [];

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['APP_FULL_BASE_URL' => 'http://127.0.0.1:8765', 'MAIL_MODE' => 'local'] as $name => $value) {
            $this->environment[$name] = getenv($name);
            putenv($name . '=' . $value);
        }
        TestDatabase::reset();
        (new TrainingStore())->db->update('users', ['email' => self::EMAIL], ['id' => 4]);
        $this->configApplication(Application::class, [CONFIG]);
        $this->enableCsrfToken();
    }

    protected function tearDown(): void
    {
        foreach ($this->environment as $name => $value) {
            putenv($value === false ? $name : $name . '=' . $value);
        }
        foreach (['change', 'reset'] as $purpose) {
            $path = AccountMail::messagePath(self::EMAIL, $purpose);
            if (is_file($path)) {
                unlink($path);
            }
        }
        parent::tearDown();
    }

    public function testProfileAllowsUsernameWithoutCodeAndKeepsNamesLocked(): void
    {
        $store = new TrainingStore();
        $this->session(['Auth' => ['id' => 4]]);
        $this->get('/mi-cuenta');
        $this->assertResponseOk();
        $this->post('/mi-cuenta', ['intent' => 'avatar', 'avatarInitial' => 'LR', 'firstName' => 'Otro', 'lastName' => 'Apellido']);
        $this->assertRedirect('/mi-cuenta');
        $row = $store->one('SELECT firstName, lastName, avatarInitial FROM users WHERE id = ?', [4]);
        $this->assertSame('Lucía', $row['firstName']);
        $this->assertSame('Mendoza', $row['lastName']);
        $this->assertSame('LR', $row['avatarInitial']);
        $this->post('/mi-cuenta', ['intent' => 'username', 'username' => 'lucia.prueba']);
        $this->assertRedirect('/mi-cuenta');
        $this->assertSame('lucia.prueba', $store->one('SELECT username FROM users WHERE id = ?', [4])['username']);
        $this->assertNull($store->one('SELECT selector FROM account_email_codes WHERE userId = ?', [4]));
        $this->post('/mi-cuenta', ['intent' => 'request']);
        $this->assertRedirect('/mi-cuenta');
        $this->restoreChallenge('change');
        $this->post('/mi-cuenta', ['intent' => 'confirm', 'username' => 'ignorar.cambio', 'code' => $this->mailCode('change'),
            'newPassword' => 'Local-calibracion-2026', 'confirmPassword' => 'Local-calibracion-2026']);
        $this->assertSame(302, $this->_response->getStatusCode(), $this->responseFeedback());
        $this->assertRedirect('/users/login');
        $this->assertSame('lucia.prueba', $store->one('SELECT username FROM users WHERE id = ?', [4])['username']);
    }

    public function testPasswordRecoveryUsesLocalCodeAndInvalidatesOldSession(): void
    {
        $this->post('/recuperar-acceso', ['intent' => 'request', 'email' => self::EMAIL]);
        $this->assertRedirect('/recuperar-acceso');
        $this->restoreChallenge('reset');
        $code = $this->mailCode('reset');
        $this->post('/recuperar-acceso', [
            'intent' => 'confirm', 'code' => $code === '000000' ? '111111' : '000000',
            'newPassword' => 'Local-calibracion-2026', 'confirmPassword' => 'Local-calibracion-2026',
        ]);
        $this->assertResponseCode(422);
        $this->assertSame(1, (int)(new TrainingStore())->one('SELECT attempts FROM account_email_codes WHERE userId = ?', [4])['attempts']);
        $this->post('/recuperar-acceso', [
            'intent' => 'confirm', 'code' => $code,
            'newPassword' => 'Local-calibracion-2026', 'confirmPassword' => 'Local-calibracion-2026',
        ]);
        $this->assertSame(302, $this->_response->getStatusCode(), $this->responseFeedback());
        $this->assertRedirect('/users/login');
        $this->session(['Auth' => ['id' => 4, 'credentialVersion' => 0]]);
        $this->get('/athlete');
        $this->assertRedirect('/users/login');
        $this->session(['Auth' => null]);
        $this->post('/users/login', ['email' => self::EMAIL, 'password' => 'Local-calibracion-2026']);
        $this->assertRedirect('/athlete');
    }

    private function restoreChallenge(string $purpose): void
    {
        // Las peticiones de integración reciben una copia de la sesión en cada despacho.
        $row = (new TrainingStore())->one('SELECT selector FROM account_email_codes WHERE userId = ? AND purpose = ?', [4, $purpose]);
        $this->assertNotNull($row);
        $this->session(['Account' => [$purpose => ['userId' => 4, 'email' => self::EMAIL, 'selector' => $row['selector']]]]);
    }

    private function mailCode(string $purpose): string
    {
        $file = AccountMail::messagePath(self::EMAIL, $purpose);
        $this->assertFileExists($file);
        $message = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(1, preg_match('/\b\d{6}\b/', $message['body'], $matches));

        return $matches[0];
    }

    private function responseFeedback(): string
    {
        preg_match('/role="alert"[^>]*>(.*?)<\/div>/s', (string)$this->_response->getBody(), $matches);

        return trim(strip_tags($matches[1] ?? ''));
    }
}
