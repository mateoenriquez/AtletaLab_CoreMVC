<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Core\Configure;
use Cake\Mailer\Mailer;
use Cake\Mailer\Transport\SmtpTransport;
use RuntimeException;

final class AccountMail
{
    public static function mode(): string
    {
        $mode = Configure::read('AtletaLab.mail.mode', 'auto');
        $host = parse_url((string)Configure::read('App.fullBaseUrl'), PHP_URL_HOST);
        if (in_array($mode, ['auto', 'local'], true) && in_array($host, ['localhost', '127.0.0.1', '[::1]'], true)) {
            return 'local';
        }

        return $mode === 'smtp' ? 'smtp' : 'disabled';
    }

    public static function send(string $email, string $purpose, string $code, int $expiresAt): void
    {
        $mode = self::mode();
        $subject = $purpose === 'reset' ? 'Recupera tu cuenta de AtletaLab' : 'Confirma cambios en tu cuenta de AtletaLab';
        $body = "Tu código es {$code}. Vence en 10 minutos y se puede usar una sola vez.";
        if ($mode === 'local') {
            $dir = TMP . 'mailbox';
            if (!is_dir($dir) && !mkdir($dir, 0700) && !is_dir($dir)) {
                throw new RuntimeException('La bandeja local no está disponible.');
            }
            if (file_put_contents(self::messagePath($email, $purpose), json_encode([
                'to' => $email, 'subject' => $subject, 'body' => $body, 'expiresAt' => $expiresAt,
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), LOCK_EX) === false) {
                throw new RuntimeException('La bandeja local no está disponible.');
            }

            return;
        }
        $settings = Configure::read('AtletaLab.mail');
        if ($mode !== 'smtp' || !$settings['host'] || !$settings['username'] || !$settings['password'] || !filter_var($settings['from'], FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('El remitente no está configurado.');
        }
        $port = (int)$settings['port'];
        if (!in_array($port, [465, 587], true)) {
            throw new RuntimeException('El puerto de envío debe ser 465 o 587.');
        }
        $transport = new SmtpTransport([
            'host' => ($port === 465 ? 'ssl://' : '') . $settings['host'], 'port' => $port, 'tls' => $port === 587,
            'username' => $settings['username'], 'password' => $settings['password'], 'timeout' => 8,
        ]);
        (new Mailer())->setTransport($transport)->setFrom([$settings['from'] => 'AtletaLab'])->setTo($email)->setSubject($subject)->deliver($body);
    }

    public static function messagePath(string $email, string $purpose): string
    {
        return TMP . 'mailbox' . DS . hash('sha256', $purpose . ':' . strtolower($email)) . '.json';
    }
}
