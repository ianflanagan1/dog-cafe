<?php

declare(strict_types=1);

namespace Tests\Unit\MapPoints;

use App\MapPoints\MapPointJson;
use App\MapPoints\MapPointsBuilder;
use App\Venues\VenueLocation;
use IanFlanagan\PhpValueCollections\ImmutableList;
use PHPUnit\Framework\TestCase;

final class MapPointsBuilderTest extends TestCase
{
    public function test_no_venues_make_no_points(): void
    {
        $this->assertSame([], $this->clustered([]));
    }

    public function test_venues_far_apart_are_single_points(): void
    {
        $venues = [
            VenueLocation::of(
                extId: 'a',
                lat: 51.0,
                lng: 0.0,
            ),
            VenueLocation::of(
                extId: 'b',
                lat: 52.0,
                lng: 0.0,
            ),
        ];

        $this->assertSame(
            [[1, 51.0, 0.0, 'a'], [1, 52.0, 0.0, 'b']],
            $this->clustered($venues),
        );
    }

    public function test_venues_near_each_other_are_a_cluster_centred_between_them_with_a_border_round_it(): void
    {
        $venues = [
            VenueLocation::of(
                extId: 'a',
                lat: 51.0,
                lng: -2.35,
            ),
            VenueLocation::of(
                extId: 'b',
                lat: 51.05,
                lng: -2.3,
            ),
        ];

        $this->assertSame(
            [[2, 51.025, -2.325, 2, [50.999, -2.351, 51.051, -2.299]]],
            $this->clustered($venues),
        );
    }

    public function test_venues_exactly_the_limit_apart_are_not_near_each_other(): void
    {
        $venues = [
            VenueLocation::of(
                extId: 'a',
                lat: 0.0,
                lng: 0.0,
            ),
            VenueLocation::of(
                extId: 'b',
                lat: 0.1,
                lng: 0.0,
            ),
        ];

        $this->assertSame(
            [[1, 0.0, 0.0, 'a'], [1, 0.1, 0.0, 'b']],
            $this->clustered($venues),
        );
    }

    public function test_the_venue_with_the_most_others_nearby_takes_them_all_and_leaves_the_rest_single(): void
    {
        // b is near a and c, which aren't near each other; d is near c alone
        $venues = [
            VenueLocation::of(
                extId: 'a',
                lat: 51.0,
                lng: 0.0,
            ),
            VenueLocation::of(
                extId: 'd',
                lat: 51.24,
                lng: 0.0,
            ),
            VenueLocation::of(
                extId: 'b',
                lat: 51.08,
                lng: 0.0,
            ),
            VenueLocation::of(
                extId: 'c',
                lat: 51.16,
                lng: 0.0,
            ),
            VenueLocation::of(
                extId: 'e',
                lat: 51.09,
                lng: 0.0,
            ),
        ];

        $points = $this->clustered($venues);

        $this->assertSame(
            [[1, 51.24, 0.0, 'd'], 4],
            [$points[0] ?? null, $points[1][3] ?? null],
        );
        $this->assertCount(2, $points);
    }

    public function test_every_venue_is_a_single_point_when_not_clustering(): void
    {
        $venues = [
            VenueLocation::of(
                extId: 'a',
                lat: 51.0,
                lng: 0.0,
            ),
            VenueLocation::of(
                extId: 'b',
                lat: 51.0,
                lng: 0.0,
            ),
        ];

        $this->assertSame(
            [[1, 51.0, 0.0, 'a'], [1, 51.0, 0.0, 'b']],
            MapPointsBuilder::generateSinglePoints(ImmutableList::fromArray($venues))->map(MapPointJson::encode(...))->items,
        );
    }

    /**
     * @param list<VenueLocation> $venues
     * @return list<list<int|float|string|list<float>>>
     */
    private function clustered(array $venues): array
    {
        return MapPointsBuilder::generateSingleAndClusterPoints(
            venues: ImmutableList::fromArray($venues),
            latClusterLimit: 0.1,
            lngClusterLimit: 0.1,
        )->map(MapPointJson::encode(...))->items;
    }
}
