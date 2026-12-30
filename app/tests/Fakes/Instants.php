<?php

declare(strict_types=1);

namespace Tests\Fakes;

use DateTimeImmutable;
use DateTimeZone;
use IanFlanagan\PhpClock\Instant;
use LogicException;

/**
 * Instants written as a date and time in UTC
 */
final readonly class Instants
{
    private function __construct()
    {
    }

    public static function utc(string $dateTime): Instant
    {
        $instant = DateTimeImmutable::createFromFormat(
            format: '!Y-m-d H:i:s',
            datetime: $dateTime,
            timezone: new DateTimeZone('UTC'),
        );

        return $instant === false
            ? throw new LogicException("Not a date and time: {$dateTime}")
            : Instant::fromMicrosecondsSinceEpoch($instant->getTimestamp() * 1_000_000);
    }
}
