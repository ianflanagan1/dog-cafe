<?php

declare(strict_types=1);

namespace Tests\Unit\OpeningHours;

use App\Enums\Locality;
use App\OpeningHours\Availability;
use App\OpeningHours\LocalTime;
use App\OpeningHours\OpenBetween;
use App\OpeningHours\OpeningHours;
use App\OpeningHours\OpenState;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\Instants;

final class AvailabilityTest extends TestCase
{
    /**
     * @return Iterator<string, array{non-empty-string, OpenState, non-empty-string}>
     */
    public static function times(): Iterator
    {
        yield 'before opening' => ['2026-01-05 08:59', OpenState::Closed, 'at 9:00 am'];
        yield 'at opening' => ['2026-01-05 09:00', OpenState::Open, '5:00 pm'];
        yield 'at closing, with days closed to come' => ['2026-01-05 17:00', OpenState::Closed, 'Friday 9:30 am'];
        yield 'the day before opening' => ['2026-01-08 12:00', OpenState::Closed, 'tomorrow 9:30 am'];
        yield 'the day before opening, at the end of the week' => ['2026-01-10 12:00', OpenState::Closed, 'tomorrow 10:00 am'];
    }

    /**
     * @param non-empty-string $dateTime
     */
    #[DataProvider('times')]
    public function test_a_venue_is_open_or_says_when_it_opens(string $dateTime, OpenState $openState, string $changeTime): void
    {
        $sundayMondayAndFriday = OpeningHours::of([
            0 => OpenBetween::of('10:00', '16:00'),
            1 => OpenBetween::of('09:00', '17:00'),
            5 => OpenBetween::of('09:30', '17:00'),
        ]);

        $this->assertAvailability(
            openState: $openState,
            changeTime: $changeTime,
            openingHours: $sundayMondayAndFriday,
            dateTime: $dateTime,
        );
    }

    public function test_a_venue_open_one_day_a_week_opens_again_that_day(): void
    {
        $this->assertAvailability(
            openState: OpenState::Closed,
            changeTime: 'Monday 9:00 am',
            openingHours: OpeningHours::of([1 => OpenBetween::of('09:00', '17:00')]),
            dateTime: '2026-01-05 18:00',
        );
    }

    public function test_a_venue_that_never_opens_has_no_time(): void
    {
        $this->assertAvailability(
            openState: OpenState::Closed,
            changeTime: '-',
            openingHours: OpeningHours::of([]),
            dateTime: '2026-01-05 12:00',
        );
    }

    /**
     * @param non-empty-string $dateTime
     */
    private function assertAvailability(OpenState $openState, string $changeTime, OpeningHours $openingHours, string $dateTime): void
    {
        $availability = Availability::at(
            openingHours: $openingHours,
            localTime: LocalTime::at(Instants::utc($dateTime), Locality::UnitedKingdom),
        );

        $this->assertSame($openState, $availability->openState);
        $this->assertSame($changeTime, $availability->changeTime);
    }
}
