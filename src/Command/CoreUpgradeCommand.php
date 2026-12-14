<?php
declare(strict_types=1);

namespace App\Command;

use App\Service\CoreSchemaUpgrade;
use Cake\Cache\Cache;
use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;
use Cake\Datasource\ConnectionManager;

final class CoreUpgradeCommand extends Command
{
    protected function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        return parent::buildOptionParser($parser)
            ->setDescription('Actualiza un esquema AtletaLab existente y conserva los registros anteriores.')
            ->addArgument('database', ['required' => true, 'help' => 'Nombre de la base que se actualiza. Debe coincidir con la conexión default.']);
    }

    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $db = ConnectionManager::get('default');
        $database = $db->execute('SELECT DATABASE() AS db')->fetch('assoc')['db'];
        if ($database !== $args->getArgument('database')) {
            $io->err('La base indicada debe coincidir con la conexión configurada.');

            return self::CODE_ERROR;
        }
        $added = (new CoreSchemaUpgrade())->run($db);
        Cache::clear('_cake_model_');
        $io->success('Esquema de AtletaLab actualizado.');
        $io->out("Ejercicios incorporados: {$added}.");

        return self::CODE_SUCCESS;
    }
}
