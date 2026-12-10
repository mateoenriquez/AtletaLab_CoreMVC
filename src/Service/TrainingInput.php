<?php
declare(strict_types=1);

namespace App\Service;

use DomainException;

final class TrainingInput
{
    public static function integer(mixed $value, int $min, int $max, string $label): int
    {
        if ((!is_int($value) && !is_string($value)) || !preg_match('/^\d{1,10}$/D', (string)$value)
            || (float)$value < $min || (float)$value > $max) {
            throw new DomainException("Revisa {$label}.");
        }

        return (int)$value;
    }

    public static function weight(mixed $value): int
    {
        if ((!is_numeric($value) || !is_scalar($value)) || !preg_match('/^\d{1,4}(?:\.\d{1,2})?$/D', (string)$value)) {
            throw new DomainException('Ingresa un peso de 0 a 9999,99 kg con hasta dos decimales.');
        }

        return (int)round((float)$value * 100);
    }

    public static function reason(mixed $value): string
    {
        return self::text($value, 300, 'el motivo');
    }

    public static function text(mixed $value, int $limit, string $label, bool $optional = false): string
    {
        if (!is_string($value)) {
            throw new DomainException("Ingresa {$label}.");
        }
        $value = trim($value);
        if ((!$optional && $value === '') || mb_strlen($value) > $limit) {
            throw new DomainException("Revisa {$label}.");
        }

        return $value;
    }

    public static function key(mixed $value): string
    {
        if (!is_string($value) || !preg_match('/^[a-f0-9]{32}$/D', $value)) {
            throw new DomainException('Vuelve a abrir el formulario e intenta de nuevo.');
        }

        return $value;
    }

    public static function entries(mixed $raw, array $snapshot): array
    {
        if (!is_array($raw) || $raw === [] || count($raw) > count($snapshot['items'])) {
            throw new DomainException('Marca y registra al menos un ejercicio de la rutina.');
        }
        $entries = [];
        foreach ($raw as $id => $value) {
            if (!isset($snapshot['items'][$id]) || !is_array($value)) {
                throw new DomainException('Uno de los ejercicios no pertenece al plan vigente para esa fecha.');
            }
            if (($value['record'] ?? '') !== '1') {
                continue;
            }
            $inputRpe = $value['rpe'] ?? '';
            if (!is_scalar($inputRpe) || !preg_match('/^\d(?:\.\d)?$/D', (string)$inputRpe)
                || (float)$inputRpe <= 1 || (float)$inputRpe >= 10) {
                throw new DomainException('Indica el RPE de cada ejercicio registrado, entre 1,1 y 9,9.');
            }
            $rawSets = $value['sets'] ?? [];
            if (!is_array($rawSets) || count($rawSets) > 50) {
                throw new DomainException('Puedes registrar hasta 50 series por ejercicio en una sesión.');
            }
            $sets = [];
            foreach ($rawSets as $set) {
                if (!is_array($set)) {
                    throw new DomainException('Revisa las series registradas.');
                }
                if (($set['reps'] ?? '') === '' && ($set['weight'] ?? '') === '') {
                    continue;
                }
                $sets[] = [
                    'reps' => self::integer($set['reps'] ?? null, 0, 200, 'las repeticiones'),
                    'weight' => self::weight($set['weight'] ?? null),
                    'warmup' => ($set['warmup'] ?? '') === '1',
                ];
            }
            $entries[$id] = ['rpe' => (float)$inputRpe, 'sets' => $sets];
        }
        if ($entries === []) {
            throw new DomainException('Marca y registra al menos un ejercicio de la rutina.');
        }
        ksort($entries, SORT_NUMERIC);

        return $entries;
    }
}
