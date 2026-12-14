<?php
declare(strict_types=1);

namespace App\Command;

use App\Service\EvaluationService;
use App\Service\TrainingCalendar;
use App\Service\TrainingStore;
use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;
use Cake\Log\Log;
use Throwable;

final class CoreTickCommand extends Command
{
    protected function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        return parent::buildOptionParser($parser)
            ->setDescription('Evalúa la última semana cerrada y aplica los ajustes autorizados ya vigentes.')
            ->addArgument('database', ['required' => true, 'help' => 'Nombre explícito de la base configurada.'])
            ->addOption('include-demo', ['boolean' => true, 'help' => 'Procesa también rutinas sintéticas persistidas.']);
    }

    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $now = TrainingCalendar::now();
        $week = TrainingCalendar::weekInput(null, $now);
        $weekStart = $week->format('Y-m-d');
        try {
            $store = new TrainingStore();
            if (($store->one('SELECT DATABASE() AS db')['db'] ?? null) !== $args->getArgument('database')) {
                $io->err('La base indicada debe coincidir con la conexión configurada.');

                return self::CODE_ERROR;
            }
            $routines = $store->all(
                'SELECT r.id, tr.trainerId FROM routines r JOIN trainer_responsibilities tr ON tr.athleteId = r.athleteId '
                . 'JOIN users u ON u.id = tr.trainerId JOIN roles ro ON ro.id = u.roleId '
                . 'WHERE ro.code = ? AND r.retiredAt IS NULL AND r.closedAt IS NULL AND r.status <> ? '
                . ($args->getOption('include-demo') ? '' : 'AND r.isDemo = 0 ')
                . 'AND EXISTS (SELECT id FROM program_versions p WHERE p.routineId = r.id) ORDER BY r.athleteId, r.id',
                ['TRAINER', 'Completada'],
            );
        } catch (Throwable $error) {
            Log::error(sprintf('core_tick: semana %s, preparación fallida (%s).', $weekStart, $error::class));
            $io->err('No se pudo preparar la evaluación periódica. Consulta logs/error.log.');
            return self::CODE_ERROR;
        }

        $service = new EvaluationService($store);
        $totals = ['evaluated' => 0, 'increased' => 0, 'returned' => 0];
        $errors = 0;
        foreach ($routines as $routine) {
            try {
                foreach ($service->process((int)$routine['id'], (int)$routine['trainerId'], $week, $now) as $key => $applied) {
                    $totals[$key] += (int)$applied;
                }
            } catch (Throwable $error) {
                $errors++;
                Log::error(sprintf('core_tick: semana %s, rutina %d fallida (%s).', $weekStart, $routine['id'], $error::class));
                $io->err(sprintf('No se pudo procesar la rutina %d. Consulta logs/error.log.', $routine['id']));
            }
        }
        $io->out(sprintf(
            'Semana %s · evaluaciones nuevas %d · aumentos %d · retornos %d · errores %d',
            $weekStart, $totals['evaluated'], $totals['increased'], $totals['returned'], $errors,
        ));

        return $errors === 0 ? self::CODE_SUCCESS : self::CODE_ERROR;
    }
}
