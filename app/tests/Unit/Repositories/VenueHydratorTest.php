<?php

declare(strict_types=1);

namespace Tests\Unit\Repositories;

use App\Enums\Locality;
use App\OpeningHours\LocalTime;
use App\Repositories\VenueHydrator;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\Instants;

final class VenueHydratorTest extends TestCase
{
    /** Open on Sunday, Monday and Friday */
    private const array VENUE = [
        'ext_id' => 'abc',
        'name' => 'The Dog',
        'image' => null,
        'types' => [],
        'open_0' => '10:00',
        'close_0' => '16:00',
        'open_1' => '09:00',
        'close_1' => '17:00',
        'open_2' => null,
        'close_2' => null,
        'open_3' => null,
        'close_3' => null,
        'open_4' => null,
        'close_4' => null,
        'open_5' => '09:30',
        'close_5' => '17:00',
        'open_6' => null,
        'close_6' => null,
    ];

    /**
     * @return Iterator<string, array{non-empty-string, bool, non-empty-string}>
     */
    public static function times(): Iterator
    {
        yield 'before opening' => ['2026-01-05 08:59', false, 'at 9:00 am'];
        yield 'at opening' => ['2026-01-05 09:00', true, '5:00 pm'];
        yield 'at closing, with days closed to come' => ['2026-01-05 17:00', false, 'Friday 9:30 am'];
        yield 'the day before opening' => ['2026-01-08 12:00', false, 'tomorrow 9:30 am'];
        yield 'the day before opening, at the end of the week' => ['2026-01-10 12:00', false, 'tomorrow 10:00 am'];
    }

    #[DataProvider('times')]
    public function test_a_venue_is_open_or_says_when_it_opens(string $dateTime, bool $open, string $changeTime): void
    {
        $this->assertSame(
            ['open' => $open, 'change_time' => $changeTime],
            VenueHydrator::openingAt(
                venue: self::VENUE,
                localTime: LocalTime::at(Instants::utc($dateTime), Locality::UnitedKingdom),
            ),
        );
    }

    public function test_a_venue_open_one_day_a_week_opens_again_that_day(): void
    {
        $venue = [...self::VENUE, 'open_0' => null, 'close_0' => null, 'open_5' => null, 'close_5' => null];

        $this->assertSame(
            ['open' => false, 'change_time' => 'Monday 9:00 am'],
            VenueHydrator::openingAt(
                venue: $venue,
                localTime: LocalTime::at(Instants::utc('2026-01-05 18:00'), Locality::UnitedKingdom),
            ),
        );
    }

    public function test_a_venue_that_never_opens_has_no_time(): void
    {
        $venue = [...self::VENUE, 'open_0' => null, 'close_0' => null, 'open_1' => null, 'close_1' => null, 'open_5' => null, 'close_5' => null];

        $this->assertSame(
            ['open' => false, 'change_time' => '-'],
            VenueHydrator::openingAt(
                venue: $venue,
                localTime: LocalTime::at(Instants::utc('2026-01-05 12:00'), Locality::UnitedKingdom),
            ),
        );
    }
}
