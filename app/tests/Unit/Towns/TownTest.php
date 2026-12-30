<?php

declare(strict_types=1);

namespace Tests\Unit\Towns;

use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\TownBuilder;

final class TownTest extends TestCase
{
    /**
     * @return Iterator<non-empty-string, array{int, int}>
     */
    public static function venueCounts(): Iterator
    {
        yield 'a small town' => [50, 13];
        yield 'the smallest larger town' => [51, 12];
        yield 'the largest larger town' => [100, 12];
        yield 'a city' => [101, 11];
    }

    #[DataProvider('venueCounts')]
    public function test_the_map_of_a_town_with_more_venues_is_zoomed_further_out(int $venueCount, int $zoom): void
    {
        $this->assertSame(
            $zoom,
            TownBuilder::named(id: 1, name: 'Bath')->withVenueCount($venueCount)->build()->zoomLevel(),
        );
    }
}
