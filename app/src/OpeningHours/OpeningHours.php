<?php

declare(strict_types=1);

namespace App\OpeningHours;

use IanFlanagan\PhpResultType\Value;

/**
 * When a venue is open in a week.
 */
final readonly class OpeningHours implements Value
{
    /**
     * @param array<int<0, 6>, OpenBetween> $byDay From 0 for Sunday to 6 for Saturday, in that order, without the days it is closed
     */
    private function __construct(public array $byDay)
    {
    }

    /**
     * @param array<int<0, 6>, OpenBetween> $byDay
     */
    public static function of(array $byDay): self
    {
        $inOrder = [];

        foreach ([0, 1, 2, 3, 4, 5, 6] as $day) {
            if (isset($byDay[$day])) {
                $inOrder[$day] = $byDay[$day];
            }
        }

        return new self($inOrder);
    }
}
