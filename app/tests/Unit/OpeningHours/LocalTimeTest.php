<?php

declare(strict_types=1);

namespace Tests\Unit\OpeningHours;

use App\Enums\Locality;
use App\OpeningHours\LocalTime;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\Instants;

final class LocalTimeTest extends TestCase
{
    /**
     * @return Iterator<string, array{non-empty-string, int, non-empty-string}>
     */
    public static function ukTimes(): Iterator
    {
        yield 'winter: GMT, same as UTC' => ['2026-01-15 09:30:05', 4, '09:30:05'];
        yield 'summer: BST, UTC+1' => ['2026-07-15 09:30:00', 3, '10:30:00'];
        yield 'summer: UTC late evening is next day' => ['2026-07-18 23:30:00', 0, '00:30:00'];
    }

    #[DataProvider('ukTimes')]
    public function test_an_instant_is_the_day_and_time_on_a_clock_in_the_uk(string $utc, int $day, string $time): void
    {
        $localTime = LocalTime::at(Instants::utc($utc), Locality::UnitedKingdom);

        $this->assertSame($day, $localTime->day);
        $this->assertSame($time, $localTime->time);
    }

    public function test_the_hours_and_minutes_leave_the_seconds_out(): void
    {
        $this->assertSame(
            '09:05',
            LocalTime::at(Instants::utc('2026-01-15 09:05:59'), Locality::UnitedKingdom)->hoursAndMinutes(),
        );
    }
}
