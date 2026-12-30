<?php

declare(strict_types=1);

namespace App\MapPoints;

use App\Framework\Support\Geo;
use App\Venues\VenueLocation;
use IanFlanagan\PhpValueCollections\ImmutableList;
use IanFlanagan\PhpValueCollections\ImmutableListElement;

/**
 * Makes map points of venues.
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
     * @param ImmutableList<VenueLocation> $venues
     * @return ImmutableList<SinglePoint>
     */
    public static function generateSinglePoints(ImmutableList $venues): ImmutableList
    {
        return $venues->map(self::createSinglePoint(...));
    }

    /**
     * The venues with others nearby as clusters, after a point for each of the rest.
     *
     * The venue with the most others nearby makes a cluster with all of them, then the one with the most among those
     * left, and so on until no two that are left are near each other.
     *
     * @param ImmutableList<VenueLocation> $venues
     * @return ImmutableList<MapPoint>
     */
    public static function generateSingleAndClusterPoints(ImmutableList $venues, float $latClusterLimit, float $lngClusterLimit): ImmutableList
    {
        $clusters = [];
        $left = self::linked(
            venues: $venues,
            latClusterLimit: $latClusterLimit,
            lngClusterLimit: $lngClusterLimit,
        );
        $centre = self::mostLinked($left);

        while ($centre instanceof LinkedVenue) {
            $partition = $left->partition(
                static fn (LinkedVenue $linkedVenue): bool => $centre->isNear($linkedVenue->position),
            );
            $clusters[] = self::createClusterPoint(
                centre: $centre->venueLocation,
                others: $partition->passing->map(
                    static fn (LinkedVenue $linkedVenue): VenueLocation => $linkedVenue->venueLocation,
                ),
            );
            $left = self::withoutCluster($partition->rest, $centre);
            $centre = self::mostLinked($left);
        }

        return self::generateSinglePoints($left->map(
            static fn (LinkedVenue $linkedVenue): VenueLocation => $linkedVenue->venueLocation,
        ))->concat(ImmutableList::fromArray($clusters));
    }

    /**
     * Each venue with those near it: less than both limits away.
     *
     * @param ImmutableList<VenueLocation> $venues
     * @return ImmutableList<LinkedVenue>
     */
    private static function linked(ImmutableList $venues, float $latClusterLimit, float $lngClusterLimit): ImmutableList
    {
        $numbered = $venues->indexed();

        return $numbered->map(static fn (ImmutableListElement $venue): LinkedVenue => LinkedVenue::of(
            position: $venue->position,
            venueLocation: $venue->element,
            near: $numbered->mapNotNull(
                static fn (ImmutableListElement $other): ?int => $other->position !== $venue->position && Geo::isWithinRectangle(
                    lat1: $venue->element->lat,
                    lng1: $venue->element->lng,
                    lat2: $other->element->lat,
                    lng2: $other->element->lng,
                    latClusterLimit: $latClusterLimit,
                    lngClusterLimit: $lngClusterLimit,
                )
                    ? $other->position
                    : null,
            ),
        ));
    }

    /**
     * The venue with the most others near it, the first of them if several have as many. Null when none has any.
     *
     * @param ImmutableList<LinkedVenue> $venues
     */
    private static function mostLinked(ImmutableList $venues): ?LinkedVenue
    {
        return $venues
            ->filter(static fn (LinkedVenue $linkedVenue): bool => !$linkedVenue->near->isEmpty())
            ->maxBy(static fn (LinkedVenue $linkedVenue): int => $linkedVenue->near->size());
    }

    /**
     * The venues that aren't in the cluster round the centre, near only each other.
     *
     * @param ImmutableList<LinkedVenue> $notNearCentre Those not near the centre, which is one of them
     * @return ImmutableList<LinkedVenue>
     */
    private static function withoutCluster(ImmutableList $notNearCentre, LinkedVenue $centre): ImmutableList
    {
        return $notNearCentre
            ->filter(static fn (LinkedVenue $linkedVenue): bool => $linkedVenue->position !== $centre->position)
            ->map(
                static fn (LinkedVenue $linkedVenue): LinkedVenue => LinkedVenue::of(
                    position: $linkedVenue->position,
                    venueLocation: $linkedVenue->venueLocation,
                    near: $linkedVenue->near->filter(static fn (int $position): bool => !$centre->isNear($position)),
                ),
            );
    }

    /**
     * @param ImmutableList<VenueLocation> $others
     */
    private static function createClusterPoint(VenueLocation $centre, ImmutableList $others): ClusterPoint
    {
        $mapBounds = $others->fold(
            seed: MapBounds::of(
                latMin: $centre->lat,
                latMax: $centre->lat,
                lngMin: $centre->lng,
                lngMax: $centre->lng,
            ),
            step: static fn (MapBounds $covered, VenueLocation $venueLocation): MapBounds => MapBounds::of(
                latMin: min($covered->latMin, $venueLocation->lat),
                latMax: max($covered->latMax, $venueLocation->lat),
                lngMin: min($covered->lngMin, $venueLocation->lng),
                lngMax: max($covered->lngMax, $venueLocation->lng),
            ),
        );
        $latBorder = ($mapBounds->latMax - $mapBounds->latMin) * self::CLUSTER_BORDER_FACTOR;
        $lngBorder = ($mapBounds->lngMax - $mapBounds->lngMin) * self::CLUSTER_BORDER_FACTOR;

        return ClusterPoint::of(
            lat: self::format(($mapBounds->latMin + $mapBounds->latMax) / 2),
            lng: self::format(($mapBounds->lngMin + $mapBounds->lngMax) / 2),
            count: max(1, $others->size() + 1),
            mapBounds: MapBounds::of(
                latMin: self::format($mapBounds->latMin - $latBorder),
                latMax: self::format($mapBounds->latMax + $latBorder),
                lngMin: self::format($mapBounds->lngMin - $lngBorder),
                lngMax: self::format($mapBounds->lngMax + $lngBorder),
            ),
        );
    }

    private static function createSinglePoint(VenueLocation $venue): SinglePoint
    {
        return SinglePoint::of(
            lat: $venue->lat,
            lng: $venue->lng,
            extId: $venue->extId,
        );
    }

    private static function format(float $degrees): float
    {
        return round($degrees, self::DECIMALS);
    }
}
