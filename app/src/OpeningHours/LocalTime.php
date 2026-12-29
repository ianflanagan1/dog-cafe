<?php

declare(strict_types=1);

namespace App\OpeningHours;

use App\Enums\Locality;
use DateTimeImmutable;
use IanFlanagan\PhpClock\Instant;
use IanFlanagan\PhpResultType\Value;

/**
 * The day of the week and the time of day that clocks in one place show, which say whether a venue there is open.
 */
final readonly class LocalTime implements Value
{
    private const int MICROSECONDS_PER_SECOND = 1_000_000;

    /**
     * @param int<0, 6> $day From 0 for Sunday to 6 for Saturday
     * @param non-empty-string $time With seconds, such as 09:05:00
     */
    private function __construct(
        public int $day,
        public string $time,
    ) {
    }

    /**
     * What clocks in the locality show at the instant, with its daylight saving.
     */
    public static function at(Instant $instant, Locality $locality): self
    {
        $dateTime = DateTimeImmutable::createFromTimestamp(intdiv(
            num1: $instant->microsecondsSinceEpoch,
            num2: self::MICROSECONDS_PER_SECOND,
        ))->setTimezone($locality->timezone());

        return new self((int) $dateTime->format('w'), $dateTime->format('H:i:s'));
    }

    /**
     * The time without its seconds, such as 09:05.
     */
    public function hoursAndMinutes(): string
    {
        return substr(
            string: $this->time,
            offset: 0,
            length: 5,
        );
    }
}
