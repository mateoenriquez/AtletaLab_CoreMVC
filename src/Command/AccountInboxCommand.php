<?php
declare(strict_types=1);

namespace App\Command;

use App\Service\AccountMail;
use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;

final class AccountInboxCommand extends Command
{
    protected function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        return $parser->setDescription('Consulta un código de la bandeja local de AtletaLab.')
            ->addArgument('email', ['required' => true])
            ->addArgument('purpose', ['required' => true, 'choices' => ['change', 'reset', 'register']]);
    }

    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $file = AccountMail::messagePath((string)$args->getArgument('email'), (string)$args->getArgument('purpose'));
        $message = is_file($file) ? json_decode(file_get_contents($file), true) : null;
        if (!$message || $message['expiresAt'] <= time()) {
            $io->error('No hay un mensaje vigente en la bandeja local.');

            return self::CODE_ERROR;
        }
        $io->out($message['body']);

        return self::CODE_SUCCESS;
    }
}
