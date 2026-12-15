<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Core\Configure;
use Cake\Mailer\Mailer;
use Cake\Mailer\Transport\SmtpTransport;
use RuntimeException;

final class AccountMail
{
    private const ALWAYSDATA_MODE = 'alwaysdata';

    public static function mode(): string
    {
        $mode = Configure::read('AtletaLab.mail.mode', 'auto');
        $host = parse_url((string)Configure::read('App.fullBaseUrl'), PHP_URL_HOST);
        if (in_array($mode, ['auto', 'local'], true) && in_array($host, ['localhost', '127.0.0.1', '[::1]'], true)) {
            return 'local';
        }

        return in_array($mode, ['smtp', self::ALWAYSDATA_MODE], true) ? 'smtp' : 'disabled';
    }

    public static function send(string $email, string $purpose, string $code, int $expiresAt): void
    {
        $mode = self::mode();
        $subject = match ($purpose) {
            'reset' => 'Recupera tu cuenta de AtletaLab',
            'register' => 'Verifica tu correo en AtletaLab',
            default => 'Confirma cambios en tu cuenta de AtletaLab',
        };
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
        $settings = Configure::read('AtletaLab.mail', []);
        $host = $settings['host'] ?? '';
        $from = $settings['from'] ?? '';
        $alwaysdata = ($settings['mode'] ?? null) === self::ALWAYSDATA_MODE;
        if ($mode !== 'smtp' || !is_string($host) || $host === '' || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('El remitente no está configurado.');
        }
        if ($alwaysdata && !preg_match('/\Asmtp-[a-z0-9](?:[a-z0-9-]{0,56}[a-z0-9])?\.alwaysdata\.net\z/i', $host)) {
            throw new RuntimeException('Configura el servidor de correo smtp-NOMBRE.alwaysdata.net.');
        }
        if (!$alwaysdata && (empty($settings['username']) || empty($settings['password']))) {
            throw new RuntimeException('El remitente no está configurado.');
        }
        $port = (int)($settings['port'] ?? 0);
        if (!in_array($port, [465, 587], true)) {
            throw new RuntimeException('El puerto de envío debe ser 465 o 587.');
        }
        $transportOptions = [
            'host' => ($port === 465 ? 'ssl://' : '') . $host, 'port' => $port, 'tls' => $port === 587, 'timeout' => 8,
        ];
        if ($alwaysdata) {
            $transportOptions['context'] = ['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]];
        } else {
            $transportOptions += ['username' => $settings['username'], 'password' => $settings['password']];
        }
        (new Mailer())->setTransport(new SmtpTransport($transportOptions))->setFrom([$from => 'AtletaLab'])->setTo($email)->setSubject($subject)->deliver($body);
    }

    public static function messagePath(string $email, string $purpose): string
    {
        return TMP . 'mailbox' . DS . hash('sha256', $purpose . ':' . strtolower($email)) . '.json';
    }
}
