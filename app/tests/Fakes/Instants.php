<?php

declare(strict_types=1);

namespace Tests\Fakes;

use DateTimeImmutable;
use DateTimeZone;
use IanFlanagan\PhpClock\Instant;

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
        return Instant::fromMicrosecondsSinceEpoch(
            new DateTimeImmutable($dateTime, new DateTimeZone('UTC'))->getTimestamp() * 1_000_000,
        );
    }
}
