<?php

declare(strict_types=1);

namespace App\OpeningHours;

use App\Framework\Support\Time;
use IanFlanagan\PhpResultType\Value;

/**
 * Whether a venue is open at a time, and when that next changes.
 */
final readonly class Availability implements Value
{
    /**
     * @param non-empty-string $changeTime "5:00 pm" when it closes, "at 9:00 am", "tomorrow 9:00 am" or "Monday 9:00 am"
     *                                     when it opens, or "-" when it never does
     */
    private function __construct(
        public OpenState $openState,
        public string $changeTime,
    ) {
    }

    public static function at(OpeningHours $openingHours, LocalTime $localTime): self
    {
        $time = $localTime->hoursAndMinutes();
        $today = $openingHours->byDay[$localTime->day] ?? null;
        $isOpen = $today !== null && $today->opens <= $time && $time < $today->closes;

        return new self(
            openState: $isOpen ? OpenState::Open : OpenState::Closed,
            changeTime: match (true) {
                $today !== null && $isOpen               => Time::militaryToCivilianTime($today->closes),
                $today !== null && $time < $today->opens => 'at ' . Time::militaryToCivilianTime($today->opens),
                default                                  => self::nextOpening($openingHours, $localTime->day),
            },
        );
    }

    /**
     * @param int<0, 6> $today
     * @return non-empty-string
     */
    private static function nextOpening(OpeningHours $openingHours, int $today): string
    {
        for ($daysAhead = 1; $daysAhead <= 7; ++$daysAhead) {
            $day = ($today + $daysAhead) % 7;
            $openBetween = $openingHours->byDay[$day] ?? null;

            if ($openBetween instanceof OpenBetween) {
                $dayName = $daysAhead === 1
                    ? 'tomorrow'
                    : Time::dayIntToString($day);

                return $dayName . ' ' . Time::militaryToCivilianTime($openBetween->opens);
            }
        }

        return '-';
    }
}
