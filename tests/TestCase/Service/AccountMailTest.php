<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Service\AccountMail;
use Cake\Core\Configure;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class AccountMailTest extends TestCase
{
    private array $originalMail;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalMail = Configure::read('AtletaLab.mail');
    }

    protected function tearDown(): void
    {
        Configure::write('AtletaLab.mail', $this->originalMail);
        parent::tearDown();
    }

    public function testAlwaysdataReportsSmtpToTheAccountFlow(): void
    {
        Configure::write('AtletaLab.mail.mode', 'alwaysdata');
        self::assertSame('smtp', AccountMail::mode());
    }

    public static function rejectedSettings(): array
    {
        return [
            'Alwaysdata with unrelated host' => [
                'alwaysdata', 'smtp.example.test', 465, 'smtp-NOMBRE.alwaysdata.net',
            ],
            'Alwaysdata with hostname suffix' => [
                'alwaysdata', 'smtp-cuenta.alwaysdata.net.example.test', 465, 'smtp-NOMBRE.alwaysdata.net',
            ],
            'Alwaysdata with configured scheme' => [
                'alwaysdata', 'ssl://smtp-cuenta.alwaysdata.net', 465, 'smtp-NOMBRE.alwaysdata.net',
            ],
            'Alwaysdata with unsupported port and no login credentials' => [
                'alwaysdata', 'smtp-cuenta-prueba.alwaysdata.net', 25, 'El puerto de envío debe ser 465 o 587.',
            ],
            'Generic SMTP without credentials' => [
                'smtp', 'smtp-cuenta-prueba.alwaysdata.net', 465, 'El remitente no está configurado.',
            ],
        ];
    }

    #[DataProvider('rejectedSettings')]
    public function testMisconfiguredTransportFailsBeforeSending(string $mode, string $host, int $port, string $error): void
    {
        Configure::write('AtletaLab.mail', compact('mode', 'host', 'port') + [
            'from' => 'origen@atletalab.test', 'username' => '', 'password' => '',
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage($error);
        AccountMail::send('', 'reset', '123456', time() + 600);
    }

    public static function tlsPorts(): array
    {
        return [[465], [587]];
    }

    #[DataProvider('tlsPorts')]
    public function testAlwaysdataAcceptsBothTlsPortsWithoutMailboxCredentials(int $port): void
    {
        Configure::write('AtletaLab.mail', [
            'mode' => 'alwaysdata', 'host' => 'smtp-cuenta-prueba.alwaysdata.net', 'port' => $port,
            'from' => 'origen@atletalab.test', 'username' => '', 'password' => '',
        ]);

        // El destinatario vacío deja comprobar la configuración sin abrir la conexión SMTP.
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The email set for `to` is empty.');
        AccountMail::send('', 'reset', '123456', time() + 600);
    }
}
