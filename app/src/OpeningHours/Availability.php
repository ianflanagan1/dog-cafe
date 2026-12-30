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
        $openNow = self::openNow(
            openingHours: $openingHours,
            day: $localTime->day,
            time: $time,
        );

        return new self(
            openState: $openNow instanceof OpenBetween ? OpenState::Open : OpenState::Closed,
            changeTime: match (true) {
                $openNow instanceof OpenBetween          => Time::militaryToCivilianTime($openNow->closes),
                $today !== null && strcmp($time, $today->opens) < 0 => 'at ' . Time::militaryToCivilianTime(
                    $today->opens,
                ),
                default                                  => self::nextOpening($openingHours, $localTime->day),
            },
        );
    }

    /**
     * The hours that the time is within: the day's own, or the day before's when they run past midnight. Null when the
     * venue is closed.
     *
     * @param int<0, 6> $day
     */
    private static function openNow(OpeningHours $openingHours, int $day, string $time): ?OpenBetween
    {
        $today = $openingHours->byDay[$day] ?? null;
        $yesterday = $openingHours->byDay[($day + 6) % 7] ?? null;

        return match (true) {
            $today !== null && strcmp($today->opens, $time) <= 0 && ($today->closesTheNextDay() || strcmp(
                string1: $time,
                string2: $today->closes,
            ) < 0) => $today,
            $yesterday !== null && $yesterday->closesTheNextDay() && strcmp($time, $yesterday->closes) < 0                 => $yesterday,
            default => null,
        };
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
