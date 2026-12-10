<?php
declare(strict_types=1);

namespace App\Service;

use DateTimeImmutable;
use DateTimeZone;
use DomainException;

final class TrainingCalendar
{
    public static function local(): DateTimeZone
    {
        return new DateTimeZone('America/Guayaquil');
    }

    public static function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', self::local());
    }

    public static function week(DateTimeImmutable $time): DateTimeImmutable
    {
        return $time->setTimezone(self::local())->modify('monday this week')->setTime(0, 0);
    }

    public static function weekInput(mixed $input, DateTimeImmutable $now): DateTimeImmutable
    {
        if ($input === null || $input === '') {
            return self::week($now)->modify('-7 days');
        }
        $date = is_string($input) ? DateTimeImmutable::createFromFormat('!Y-m-d', $input, self::local()) : false;
        if (!$date || $date->format('Y-m-d') !== $input || $date->format('N') !== '1' || $date >= self::week($now)) {
            throw new DomainException('Selecciona un lunes de una semana ya terminada.');
        }

        return $date;
    }

    public static function sessionInput(mixed $input, DateTimeImmutable $now): DateTimeImmutable
    {
        $format = is_string($input) && strlen($input) === 19 ? 'Y-m-d\TH:i:s' : 'Y-m-d\TH:i';
        $date = is_string($input) ? DateTimeImmutable::createFromFormat('!' . $format, $input, self::local()) : false;
        if (!$date || $date->format($format) !== $input || $date > $now) {
            throw new DomainException('Ingresa una fecha y hora de entrenamiento válida que no esté en el futuro.');
        }

        return $date;
    }

    public static function dateRange(mixed $from, mixed $through): array
    {
        $start = self::rangeDate($from);
        $end = self::rangeDate($through);
        if ($start && $end && $start > $end) {
            throw new DomainException('La fecha inicial debe ser anterior o igual a la final.');
        }

        return [$start ? self::utc($start) : null, $end ? self::utc($end->modify('+1 day')) : null];
    }

    private static function rangeDate(mixed $input): ?DateTimeImmutable
    {
        if ($input === null || $input === '') {
            return null;
        }
        $date = is_string($input) ? DateTimeImmutable::createFromFormat('!Y-m-d', $input, self::local()) : false;
        if (!$date || $date->format('Y-m-d') !== $input) {
            throw new DomainException('Ingresa fechas válidas para filtrar las sesiones.');
        }

        return $date;
    }

    public static function utc(DateTimeImmutable $date): string
    {
        return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    public static function fromUtc(string $date): DateTimeImmutable
    {
        return (new DateTimeImmutable($date, new DateTimeZone('UTC')))->setTimezone(self::local());
    }
}
