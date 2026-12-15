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
use Cake\Core\Configure;

final class CoreDemoCommand extends Command
{
    protected function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        return parent::buildOptionParser($parser)
            ->setDescription('Agrega plantillas, atletas y sesiones sintéticas identificadas como demostración.')
            ->addArgument('database', ['required' => true, 'help' => 'Nombre explícito de la base de demostración.'])
            ->addOption('starter-athletes', ['boolean' => true, 'help' => 'Incluye las cuatro cuentas .test del SQL de instalación. Solo para bases de pruebas.'])
            ->addOption('feedback', ['boolean' => true, 'help' => 'Incluye el historial de hipertrofia intermedia con un tercer caso listo para cerrar.']);
    }

    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $includeStarters = (bool)$args->getOption('starter-athletes');
        $host = parse_url((string)Configure::read('App.fullBaseUrl'), PHP_URL_HOST);
        if ($includeStarters && !in_array($host, ['localhost', '127.0.0.1', '[::1]'], true)) {
            $io->err('La opción --starter-athletes requiere una URL local de pruebas.');

            return self::CODE_ERROR;
        }
        $store = new TrainingStore();
        $database = $store->one('SELECT DATABASE() AS db')['db'];
        if ($database !== $args->getArgument('database')) {
            $io->err('La base indicada debe coincidir con la conexión configurada.');

            return self::CODE_ERROR;
        }
        $includeFeedback = (bool)$args->getOption('feedback');
        [$created, $weekly, $feedback] = $store->withMaintenanceLock(function () use ($includeStarters, $includeFeedback, $store): array {
            return $store->db->transactional(function () use ($includeStarters, $includeFeedback, $store): array {
                $now = TrainingCalendar::now();
                $demo = new TrainingDemo($store);
                $created = $demo->seed($now);
                $weekly = (new WeeklyDemo($store))->seed($now, $includeStarters);
                $feedback = $includeFeedback && $demo->seedFeedback($now);

                return [$created, $weekly, $feedback];
            });
        });
        if ($created) {
            $io->success('Datos de demostración creados. Usa el panel ADMIN para fijar contraseñas de las cuentas ficticias que usarás.');
        } else {
            $io->out('La base ya contiene los datos de demostración.');
        }
        $io->out('Planes semanales añadidos: ' . count($weekly) . '.');
        if ($feedback) {
            $io->success('Retroalimentación intermedia preparada. El tercer caso para cerrar pertenece a demo.intermedio3@atletalab.test.');
        }

        return self::CODE_SUCCESS;
    }
}
