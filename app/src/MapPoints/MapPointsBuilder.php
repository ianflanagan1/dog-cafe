<?php

declare(strict_types=1);

namespace App\MapPoints;

use App\Framework\Support\Geo;
use App\Framework\Support\StandardTypes;
use App\Models\Venue;

/**
 * Makes map points of venues.
 *
 * @phpstan-import-type NonNegInt from StandardTypes
 * @phpstan-import-type VenueMapRaw from Venue
 */
final readonly class MapPointsBuilder
{
    private const int DECIMALS = 6;

    private const float CLUSTER_BORDER_FACTOR = 0.02;

    private function __construct()
    {
    }

    /**
     * A point for each venue.
     *
     * @param list<VenueMapRaw> $venues
     * @return list<SinglePoint>
     */
    public static function generateSinglePoints(array $venues): array
    {
        return array_map(self::createSinglePoint(...), $venues);
    }

    /**
     * The venues with others nearby as clusters, after a point for each of the rest.
     *
     * The venue with the most others nearby makes a cluster with all of them, then the one with the most among those
     * left, and so on until no two that are left are near each other.
     *
     * @param list<VenueMapRaw> $venues
     * @return list<MapPoint>
     */
    public static function generateSingleAndClusterPoints(array $venues, float $latClusterLimit, float $lngClusterLimit): array
    {
        $clusters = [];
        $links = self::links(
            venues: $venues,
            latClusterLimit: $latClusterLimit,
            lngClusterLimit: $lngClusterLimit,
        );
        $members = self::largestGroup($links);

        while ($members !== []) {
            $clusters[] = self::createClusterPoint(array_map(
                callback: static fn (int $index): array => $venues[$index],
                array: $members,
            ));
            $links = self::withoutMembers($links, $members);
            $members = self::largestGroup($links);
        }

        return [
            ...self::generateSinglePoints(array_values(array_intersect_key($venues, $links))),
            ...$clusters,
        ];
    }

    /**
     * For each venue, by its index, the indexes of those near it: less than both limits away.
     *
     * @param list<VenueMapRaw> $venues
     * @return list<list<NonNegInt>>
     */
    private static function links(array $venues, float $latClusterLimit, float $lngClusterLimit): array
    {
        $links = array_fill(
            start_index: 0,
            count: count($venues),
            value: [],
        );

        foreach ($venues as $i => $venue) {
            for ($j = $i + 1; $j < count($venues); ++$j) {
                if (Geo::isWithinRectangle(
                    lat1: $venue['lat'],
                    lng1: $venue['lng'],
                    lat2: $venues[$j]['lat'],
                    lng2: $venues[$j]['lng'],
                    latClusterLimit: $latClusterLimit,
                    lngClusterLimit: $lngClusterLimit,
                )) {
                    $links[$i][] = $j;
                    $links[$j][] = $i;
                }
            }
        }

        return $links;
    }

    /**
     * The index of the venue with the most links, the first of them if several have as many, then those it links to.
     * Empty when no venue has a link.
     *
     * @param array<NonNegInt, list<NonNegInt>> $linksByVenue
     * @return list<NonNegInt>
     */
    private static function largestGroup(array $linksByVenue): array
    {
        $most = [];
        $centre = 0;

        foreach ($linksByVenue as $index => $links) {
            if (count($links) > count($most)) {
                $most = $links;
                $centre = $index;
            }
        }

        return $most === []
            ? []
            : [$centre, ...$most];
    }

    /**
     * The links between the venues that aren't members.
     *
     * @param array<NonNegInt, list<NonNegInt>> $linksByVenue
     * @param non-empty-list<NonNegInt> $members
     * @return array<NonNegInt, list<NonNegInt>>
     */
    private static function withoutMembers(array $linksByVenue, array $members): array
    {
        $isMember = array_flip($members);

        return array_map(
            callback: static fn (array $links): array => array_values(array_filter(
                array: $links,
                callback: static fn (int $index): bool => !isset($isMember[$index]),
            )),
            array: array_diff_key($linksByVenue, $isMember),
        );
    }

    /**
     * @param non-empty-list<VenueMapRaw> $venues
     */
    private static function createClusterPoint(array $venues): ClusterPoint
    {
        $lats = array_column($venues, 'lat');
        $lngs = array_column($venues, 'lng');
        $latMin = min($lats);
        $latMax = max($lats);
        $lngMin = min($lngs);
        $lngMax = max($lngs);

        $latBorder = ($latMax - $latMin) * self::CLUSTER_BORDER_FACTOR;
        $lngBorder = ($lngMax - $lngMin) * self::CLUSTER_BORDER_FACTOR;

        return ClusterPoint::of(
            lat: self::format(($latMin + $latMax) / 2),
            lng: self::format(($lngMin + $lngMax) / 2),
            count: count($venues),
            mapBounds: MapBounds::of(
                latMin: self::format($latMin - $latBorder),
                latMax: self::format($latMax + $latBorder),
                lngMin: self::format($lngMin - $lngBorder),
                lngMax: self::format($lngMax + $lngBorder),
            ),
        );
    }

    /**
     * @param VenueMapRaw $venue
     */
    private static function createSinglePoint(array $venue): SinglePoint
    {
        return SinglePoint::of(
            lat: $venue['lat'],
            lng: $venue['lng'],
            extId: $venue['ext_id'],
        );
    }

    private static function format(float $degrees): float
    {
        return round($degrees, self::DECIMALS);
    }
}
