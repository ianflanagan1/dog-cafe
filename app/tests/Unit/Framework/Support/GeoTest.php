<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Support;

use App\Framework\Support\Geo;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class GeoTest extends TestCase
{
    /**
     * @return Iterator<non-empty-string, array{float, float, bool}>
     */
    public static function neighbours(): Iterator
    {
        yield 'nearer than both limits' => [51.25, -1.75, true];
        yield 'as far as the latitude limit' => [51.5, -2.0, false];
        yield 'as far as the longitude limit' => [51.0, -1.0, false];
        yield 'nearer in latitude alone' => [51.0, 2.0, false];
        yield 'nearer in longitude alone' => [-51.0, -2.0, false];
    }

    public function test_the_distance_between_two_points_is_the_straight_line_in_kilometres(): void
    {
        // 2 degrees of latitude are 222.639 km, and 3 of longitude at 70 km each are 210 km
        $this->assertEqualsWithDelta(
            306.053,
            Geo::getDistanceForOrdinalRanking(
                mainLat: 51.0,
                mainLng: -1.0,
                secondaryLat: 53.0,
                secondaryLng: -4.0,
                kmPerLng: 70.0,
            ),
            0.001,
        );
    }

    public function test_a_degree_of_longitude_shrinks_from_the_equator_to_the_poles(): void
    {
        $this->assertEqualsWithDelta(
            111.319,
            Geo::getKmPerLng(0.0),
            0.001,
        );
        $this->assertEqualsWithDelta(
            55.660,
            Geo::getKmPerLng(60.0),
            0.001,
        );
        $this->assertEqualsWithDelta(
            0.0,
            Geo::getKmPerLng(90.0),
            0.001,
        );
    }

    #[DataProvider('neighbours')]
    public function test_a_point_is_near_another_when_it_is_nearer_than_both_limits(float $lat, float $lng, bool $isNear): void
    {
        $this->assertSame(
            $isNear,
            Geo::isWithinRectangle(
                lat1: 51.0,
                lng1: -2.0,
                lat2: $lat,
                lng2: $lng,
                latClusterLimit: 0.5,
                lngClusterLimit: 1.0,
            ),
        );
    }
}
