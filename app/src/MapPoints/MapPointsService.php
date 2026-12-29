<?php

declare(strict_types=1);

namespace App\MapPoints;

use App\Enums\Locality;
use App\Enums\OpeningFilter;
use App\Enums\VenueType;
use App\Framework\Support\StandardTypes;
use App\OpeningHours\LocalTime;
use App\Venues\InRectangle;
use App\Venues\Venues;
use App\Venues\VenueSearch;
use IanFlanagan\PhpClock\Clock;

/**
 * Service responsible for producing map point data of Venues within a given map rectangle.
 *
 * At lower zoom levels ("zoomed out") nearby Venues are clustered into a single points, and at lower zoom levels, only
 * individual Venues are returned. Due to the performance cost of calculating clusters of many points, clusters are
 * pre-calculated and saved to cache files on disk for lower zoom levels. At higher zoom levels, points are pulled from
 * database (with clusters calculated as required).
 *
 * A `chunk` is geographic rectangle with pre-calculated points (single and cluster), for a particular set of filters,
 * at a particular zoom level, saved to a cache file on disk. When a search is determined to use cache, the `chunks`
 * that overlap with the search rectangle are combined and then filtered to provide the final results.
 *
 * @phpstan-import-type PosInt from StandardTypes
 * @phpstan-import-type NonNegInt from StandardTypes
 * @phpstan-import-type MapZoom from StandardTypes
 * @phpstan-import-type DayOfWeek from StandardTypes
 */
final readonly class MapPointsService
{
    private const int ZOOM_MIN = 2;

    private const int CACHED_ZOOM_MAX = 12;

    private const int CLUSTERING_ZOOM_MAX = 15;

    /**
     * Configuration array for spacial clustering of points at each level of zoom (0-22)
     *
     * Calculating the distance between two points is expensive, so `latClusterLimit` and `lngClusterLimit` are used
     * pre-filter points.
     *
     * @param array{
     *      app_env: non-empty-string,
     * } $config
     * @param array<MapZoom, array{
     *      latClusterLimit: float,
     *      lngClusterLimit: float,
     *      latChunkSize: float,
     *      lngChunkSize: float,
     *      chunkDecimals: PosInt,
     * }> $zoomLevelProperties
     */
    public function __construct(
        private array $config,
        private array $zoomLevelProperties,
        private Venues $venues,
        private Clock $clock,
        private MapCacheFileManager $mapCacheFileManager,
    ) {
    }

    /**
     * @param MapZoom $zoom
     * @param list<VenueType> $types
     * @return list<MapPoint>
     */
    public function get(float $lat1, float $lat2, float $lng1, float $lng2, array $types, OpeningFilter $openingFilter, int $zoom): array
    {
        $shownZoom = max($zoom, self::ZOOM_MIN);

        // If zoom level is low enough (and not dev environment), read from cache files
        if ($shownZoom <= self::CACHED_ZOOM_MAX && $this->config['app_env'] !== 'local') {
            return $this->getFromCacheFiles(
                lat1: $lat1,
                lat2: $lat2,
                lng1: $lng1,
                lng2: $lng2,
                types: $types,
                openingFilter: $openingFilter,
                zoom: $shownZoom,
            );
        }

        // Otherwise, create points from database
        return $this->getFromDatabase(
            lat1: $lat1,
            lat2: $lat2,
            lng1: $lng1,
            lng2: $lng2,
            types: $types,
            openingFilter: $openingFilter,
            zoom: $shownZoom,
        );
    }

    /**
     * @param list<VenueType> $types
     * @param MapZoom $zoom
     * @return list<MapPoint>
     */
    private function getFromCacheFiles(float $lat1, float $lat2, float $lng1, float $lng2, array $types, OpeningFilter $openingFilter, int $zoom): array
    {
        $properties = $this->zoomLevelProperties[$zoom];

        return $this->mapCacheFileManager->getPoints(
            lat1: $lat1,
            lat2: $lat2,
            lng1: $lng1,
            lng2: $lng2,
            types: $types,
            openingFilter: $openingFilter,
            localTime: LocalTime::at($this->clock->now(), Locality::UnitedKingdom),
            zoom: $zoom,
            latChunkSize: $properties['latChunkSize'],
            lngChunkSize: $properties['lngChunkSize'],
            chunkDecimals: $properties['chunkDecimals'],
        );
    }

    /**
     * @param MapZoom $zoom
     * @param list<VenueType> $types
     * @return list<MapPoint>
     */
    private function getFromDatabase(float $lat1, float $lat2, float $lng1, float $lng2, array $types, OpeningFilter $openingFilter, int $zoom): array
    {
        $venues = $this->venues->locations(VenueSearch::of(
            venueArea: InRectangle::of(MapBounds::of(
                latMin: min($lat1, $lat2),
                latMax: max($lat1, $lat2),
                lngMin: min($lng1, $lng2),
                lngMax: max($lng1, $lng2),
            )),
            types: $types,
            openingFilter: $openingFilter,
            localTime: LocalTime::at($this->clock->now(), Locality::UnitedKingdom),
        ));

        if ($venues === []) {
            return [];
        }

        $properties = $this->zoomLevelProperties[$zoom];

        // If zoom level is high enough, disable clustering
        if ($zoom >= self::CLUSTERING_ZOOM_MAX) {
            return MapPointsBuilder::generateSinglePoints($venues);
        }

        // Otherwise, cluster nearby points
        return MapPointsBuilder::generateSingleAndClusterPoints(
            venues: $venues,
            latClusterLimit: $properties['latClusterLimit'],
            lngClusterLimit: $properties['lngClusterLimit'],
        );
    }
}
