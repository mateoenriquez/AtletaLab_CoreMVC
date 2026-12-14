<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Application;
use App\Service\AccountCodes;
use App\Service\AccountMail;
use App\Service\ProfilePhoto;
use App\Service\TrainingStore;
use App\Test\Support\TestDatabase;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use Laminas\Diactoros\UploadedFile;
use PHPUnit\Framework\Attributes\DataProvider;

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
        $store->db->update('users', ['avatarInitial' => 'LR'], ['id' => 4]);
        $this->session(['Auth' => ['id' => 4]]);
        $this->get('/mi-cuenta');
        $this->assertResponseOk();
        $this->assertResponseContains('class="profile-avatar__initial">L</span>');
        $this->assertResponseNotContains('name="avatarInitial"');
        $this->post('/mi-cuenta', ['intent' => 'avatar', 'avatarInitial' => 'LR', 'firstName' => 'Otro', 'lastName' => 'Apellido']);
        $this->assertResponseCode(422);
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

    public static function photoRoles(): array
    {
        return ['admin' => [1, '/'], 'trainer' => [2, '/trainer'], 'athlete' => [4, '/athlete']];
    }

    #[DataProvider('photoRoles')]
    public function testProfilePhotoRoundTripBelongsToTheCurrentAccount(int $id, string $home): void
    {
        if (!ProfilePhoto::supportedFormats()) {
            $this->markTestSkipped('Se requiere GD con soporte PNG para verificar la carga de fotos.');
        }
        $store = new TrainingStore();
        $this->session(['Auth' => ['id' => $id]]);
        $this->get('/mi-cuenta');
        $this->assertResponseContains('multipart/form-data');

        $source = imagecreatetruecolor(120, 160);
        imagefill($source, 0, 0, imagecolorallocate($source, 40, 91, 143));
        ob_start();
        imagepng($source);
        $original = (string)ob_get_clean();
        $this->configRequest(['files' => ['profilePhoto' => $this->upload($original)]]);
        $this->post('/mi-cuenta', ['intent' => 'uploadPhoto', 'userId' => 7]);
        $this->replaceRequest([]);
        $this->assertSame(302, $this->_response->getStatusCode(), $this->responseFeedback());
        $this->assertRedirect('/mi-cuenta');
        $this->assertNull($store->one('SELECT content FROM account_avatar_photos WHERE userId = ?', [7]));
        $this->assertSame(0, (int)$store->one('SELECT credentialVersion FROM users WHERE id = ?', [$id])['credentialVersion']);

        $this->get($home);
        $this->assertResponseOk();
        $this->assertResponseContains('class="profile-avatar__image"');
        $this->get('/mi-cuenta/foto?userId=7');
        $this->assertResponseOk();
        $this->assertContentType('image/png');
        $this->assertHeader('Cross-Origin-Resource-Policy', 'same-origin');
        $rendered = (string)$this->_response->getBody();
        $this->assertSame([256, 256, IMAGETYPE_PNG], array_slice(getimagesizefromstring($rendered), 0, 3));

        $this->configRequest(['files' => ['profilePhoto' => $this->upload('archivo sin imagen')]]);
        $this->post('/mi-cuenta', ['intent' => 'uploadPhoto']);
        $this->replaceRequest([]);
        $this->assertResponseCode(422);
        $this->get('/mi-cuenta/foto');
        $this->assertSame($rendered, (string)$this->_response->getBody());

        $this->post('/mi-cuenta', ['intent' => 'removePhoto']);
        $this->assertRedirect('/mi-cuenta');
        $this->get('/mi-cuenta/foto');
        $this->assertResponseCode(404);
        $this->get('/mi-cuenta');
        $this->assertResponseOk();
        $this->assertResponseNotContains('class="profile-avatar__image"');
    }

    public function testProfilePhotoRequiresAnAuthenticatedAccount(): void
    {
        $this->get('/mi-cuenta/foto');
        $this->assertRedirect('/users/login');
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
        $this->assertNull((new TrainingStore())->one('SELECT selector FROM account_email_codes WHERE userId = ?', [4]));
        $this->post('/recuperar-acceso', [
            'intent' => 'confirm', 'code' => $code,
            'newPassword' => 'Clave-distinta-2026', 'confirmPassword' => 'Clave-distinta-2026',
        ]);
        $this->assertResponseCode(422);
        $this->session(['Auth' => ['id' => 4, 'credentialVersion' => 0]]);
        $this->get('/athlete');
        $this->assertRedirect('/users/login');
        $this->session(['Auth' => null]);
        $this->post('/users/login', ['email' => self::EMAIL, 'password' => 'Local-calibracion-2026']);
        $this->assertRedirect('/athlete');
    }

    public function testRecoveryRejectsExpiredCodeAndFiveFailedAttempts(): void
    {
        $store = new TrainingStore();
        $this->post('/recuperar-acceso', ['intent' => 'request', 'email' => self::EMAIL]);
        $this->assertRedirect('/recuperar-acceso');
        $this->restoreChallenge('reset');
        $code = $this->mailCode('reset');
        $confirmation = ['intent' => 'confirm', 'newPassword' => 'Local-calibracion-2026', 'confirmPassword' => 'Local-calibracion-2026'];
        $key = ['userId' => 4, 'purpose' => 'reset'];

        $store->db->update('account_email_codes', ['expiresAt' => time() - 1], $key);
        $this->post('/recuperar-acceso', $confirmation + ['code' => $code]);
        $this->assertResponseCode(422);
        $this->assertSame(0, (int)$store->one('SELECT attempts FROM account_email_codes WHERE userId = ?', [4])['attempts']);

        $store->db->update('account_email_codes', ['expiresAt' => time() + 600], $key);
        $wrong = $code === '000000' ? '111111' : '000000';
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/recuperar-acceso', $confirmation + ['code' => $wrong]);
            $this->assertResponseCode(422);
        }
        $this->post('/recuperar-acceso', $confirmation + ['code' => $code]);
        $this->assertResponseCode(422);
        $this->assertSame(5, (int)$store->one('SELECT attempts FROM account_email_codes WHERE userId = ?', [4])['attempts']);
        $this->assertSame(0, (int)$store->one('SELECT credentialVersion FROM users WHERE id = ?', [4])['credentialVersion']);
    }

    public function testCredentialUpdatesRevokeChallengesAndPreserveVersionWithAnOlderEntity(): void
    {
        $store = new TrainingStore();
        $codes = new AccountCodes($store);
        $users = TableRegistry::getTableLocator()->get('Users');
        $passwordEdit = $users->get(4);
        $emailEdit = $users->get(4);
        $this->assertNotNull($codes->issue(4, self::EMAIL, 'change'));
        $this->assertNotNull($codes->issue(4, self::EMAIL, 'reset'));

        $users->saveOrFail($users->patchEntity($passwordEdit, ['password' => 'Clave-administrada-2026']));
        $this->assertSame(1, $passwordEdit->credentialVersion);
        $this->assertNull($store->one('SELECT selector FROM account_email_codes WHERE userId = ?', [4]));
        $this->assertNotNull($codes->issue(4, self::EMAIL, 'reset'));

        $users->saveOrFail($users->patchEntity($emailEdit, ['email' => 'correo-actualizado@atletalab.test']));
        $this->assertSame(2, $emailEdit->credentialVersion);
        $this->assertSame(2, $users->get(4)->credentialVersion);
        $this->assertNull($store->one('SELECT selector FROM account_email_codes WHERE userId = ?', [4]));
        $this->session(['Auth' => ['id' => 4, 'credentialVersion' => 1]]);
        $this->get('/athlete');
        $this->assertRedirect('/users/login');
    }

    private function restoreChallenge(string $purpose): void
    {
        // Las peticiones de integración reciben una copia de la sesión en cada despacho.
        $row = (new TrainingStore())->one('SELECT selector FROM account_email_codes WHERE userId = ? AND purpose = ?', [4, $purpose]);
        $this->assertNotNull($row);
        $this->session(['Account' => [$purpose => ['userId' => 4, 'email' => self::EMAIL, 'selector' => $row['selector']]]]);
    }

    private function upload(string $bytes): UploadedFile
    {
        $stream = fopen('php://memory', 'r+');
        fwrite($stream, $bytes);
        rewind($stream);

        return new UploadedFile($stream, strlen($bytes), UPLOAD_ERR_OK, 'perfil.png', 'image/png');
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
