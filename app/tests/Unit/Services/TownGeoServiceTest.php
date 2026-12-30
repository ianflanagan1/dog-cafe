<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\TownGeoService;
use App\Towns\TownDirectory;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\FakeCachedTexts;
use Tests\Fakes\FakeTowns;
use Tests\Fixtures\TownBuilder;

final class TownGeoServiceTest extends TestCase
{
    public function test_the_closest_town_is_given_and_of_two_as_close_the_one_with_the_most_venues(): void
    {
        $townGeoService = new TownGeoService(new TownDirectory(
            towns: new FakeTowns([
                TownBuilder::named(id: 1, name: 'Small')->withLat(50.0)->withVenueCount(1)->build(),
                TownBuilder::named(id: 2, name: 'Large')->withLat(52.0)->withVenueCount(9)->build(),
            ]),
            cachedTexts: new FakeCachedTexts([]),
        ));

        $this->assertSame(
            'Small',
            $townGeoService->getClosestTown(lat: 50.9, lng: -2.359167)?->name,
        );
        $this->assertSame(
            'Large',
            $townGeoService->getClosestTown(lat: 51.0, lng: -2.359167)?->name,
        );
    }
}
