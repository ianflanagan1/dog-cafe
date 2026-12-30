<?php

declare(strict_types=1);

namespace Tests\Unit\OpeningHours;

use App\OpeningHours\OpenBetween;
use App\OpeningHours\OpeningHours;
use IanFlanagan\PhpValueEquality\Testing\EqualityAssertion;
use PHPUnit\Framework\TestCase;

final class OpeningHoursTest extends TestCase
{
    public function test_every_day_is_held_in_the_weeks_order_whatever_order_they_are_given_in(): void
    {
        $openBetween = OpenBetween::of('09:00', '17:00');

        $openingHours = OpeningHours::of([
            6 => $openBetween,
            4 => $openBetween,
            2 => $openBetween,
            0 => $openBetween,
            1 => $openBetween,
            3 => $openBetween,
            5 => $openBetween,
        ]);

        EqualityAssertion::assertEqual(
            expected: [$openBetween, $openBetween, $openBetween, $openBetween, $openBetween, $openBetween, $openBetween],
            actual: $openingHours->byDay,
        );
    }
}
