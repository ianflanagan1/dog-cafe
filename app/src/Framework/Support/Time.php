<?php

declare(strict_types=1);

namespace App\Framework\Support;

final class Time
{
    /**
     * @param int<0, 6> $day
     * @return non-empty-string
     */
    public static function dayIntToString(int $day): string
    {
        return match ($day) {
            0 => 'Sunday',
            1 => 'Monday',
            2 => 'Tuesday',
            3 => 'Wednesday',
            4 => 'Thursday',
            5 => 'Friday',
            6 => 'Saturday',
        };
    }

    /**
     * A time of day as a 12-hour clock has it: "5:30 pm", "midday" or "midnight".
     *
     * @param non-empty-string $time Such as 17:30 or 17:30:00
     * @return non-empty-string
     */
    public static function militaryToCivilianTime(string $time): string
    {
        $hour = (int) substr(
            string: $time,
            offset: 0,
            length: 2,
        ) % 24;
        $minutes = substr(
            string: $time,
            offset: 3,
            length: 2,
        );

        return match (true) {
            $minutes === '00' && $hour === 12 => 'midday',
            $minutes === '00' && $hour === 0  => 'midnight',
            default => ($hour % 12 === 0 ? 12 : $hour % 12) . ':' . $minutes . ($hour < 12 ? ' am' : ' pm'),
        };
    }
}
