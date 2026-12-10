<?php
declare(strict_types=1);

namespace App\Service;

use DateTimeImmutable;

final class TrainingSchedule
{
    public const DAYS = [1 => 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];

    public static function itemsFor(array $items, DateTimeImmutable $date): array
    {
        $day = (int)$date->setTimezone(TrainingCalendar::local())->format('N');

        return array_filter($items, static fn(array $item): bool => !isset($item['day']) || (int)$item['day'] === $day);
    }

    public static function scheduled(array $items): bool
    {
        return in_array(true, array_map(static fn(array $item): bool => isset($item['day']), $items), true);
    }
}
