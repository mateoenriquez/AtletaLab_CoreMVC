<?php
declare(strict_types=1);

namespace App\Command;

use App\Service\TrainingCalendar;
use App\Service\TrainingDemo;
use App\Service\TrainingStore;
use App\Service\WeeklyDemo;
use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;

final class CoreDemoCommand extends Command
{
    protected function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        return parent::buildOptionParser($parser)
            ->setDescription('Agrega plantillas, atletas y sesiones sintéticas identificadas como demostración.')
            ->addArgument('database', ['required' => true, 'help' => 'Nombre explícito de la base de demostración.'])
            ->addOption('starter-athletes', ['boolean' => true, 'help' => 'Incluye las cuatro cuentas .test del SQL de instalación. Solo para bases de pruebas.']);
    }

    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $store = new TrainingStore();
        $database = $store->one('SELECT DATABASE() AS db')['db'];
        if ($database !== $args->getArgument('database')) {
            $io->err('La base indicada debe coincidir con la conexión configurada.');

            return self::CODE_ERROR;
        }
        $store->withMaintenanceLock(function () use ($args, $io, $store): void {
            $now = TrainingCalendar::now();
            if ((new TrainingDemo($store))->seed($now)) {
                $io->success('Datos de demostración creados. Usa el panel ADMIN para fijar contraseñas de las cuentas ficticias que usarás.');
            } else {
                $io->out('La base ya contiene los datos de demostración.');
            }
            $weekly = (new WeeklyDemo($store))->seed($now, (bool)$args->getOption('starter-athletes'));
            $io->out('Planes semanales añadidos: ' . count($weekly) . '.');
        });

        return self::CODE_SUCCESS;
    }
}
