<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Table\ExercisesTable;
use Cake\Http\Exception\NotFoundException;

final class ExerciseCatalog
{
    public function __construct(private readonly TrainingStore $store)
    {
    }

    public function import(): int
    {
        return $this->store->db->transactional(function (): int {
            $count = 0;
            $present = array_fill_keys(array_column($this->store->all('SELECT code FROM exercises'), 'code'), true);
            foreach (self::definitions() as $code => $definition) {
                if (isset($definition['seed']) && !isset($present[$code])) {
                    $this->store->insert('exercises', $definition['seed'] + ['code' => $code]);
                    $count++;
                }
            }

            return $count;
        });
    }

    public function browse(string $text, string $group, string $equipment): array
    {
        $sql = 'SELECT * FROM exercises WHERE 1 = 1';
        $params = [];
        if ($text !== '') {
            $sql .= ' AND (name LIKE ? OR code LIKE ?)';
            $params = ['%' . $text . '%', '%' . $text . '%'];
        }
        if (in_array($group, ExercisesTable::MUSCLE_GROUPS, true)) {
            $sql .= ' AND muscleGroup = ?';
            $params[] = $group;
        }
        $rows = array_map(self::decorate(...), $this->store->all($sql . ' ORDER BY name, id', $params));

        return $equipment === '' ? $rows : array_values(array_filter($rows, static fn(array $row): bool => $row['equipment'] === $equipment));
    }

    public function get(int $id): array
    {
        $exercise = $this->store->one('SELECT * FROM exercises WHERE id = ?', [$id]);
        if (!$exercise) {
            throw new NotFoundException('No se encontró el ejercicio.');
        }

        return self::decorate($exercise);
    }

    public static function equipment(): array
    {
        $names = array_unique(array_column(self::definitions(), 'equipment'));
        sort($names, SORT_NATURAL);

        return $names;
    }

    public function forPlan(array $items): array
    {
        if (!$items) {
            return [];
        }
        $ids = array_values(array_unique(array_column($items, 'exerciseId')));
        $sql = 'SELECT id, code, muscleGroup, name FROM exercises WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
        $catalog = array_column($this->store->all($sql, $ids), null, 'id');

        return array_map(static fn(array $item): array => $item + self::decorate($catalog[$item['exerciseId']]), $items);
    }

    public static function decorate(array $exercise): array
    {
        $info = self::definitions()[$exercise['code']] ?? [];

        return $exercise + [
            'equipment' => $info['equipment'] ?? null, 'primary' => $info['primary'] ?? $exercise['muscleGroup'],
            'secondary' => $info['secondary'] ?? '',
            'image' => $info ? 'exercises/' . strtolower($exercise['code']) . '.jpg' : null,
        ];
    }

    private static function definitions(): array
    {
        static $data;

        return $data ??= require CONFIG . 'exercise_catalog.php';
    }
}
