<?php

declare(strict_types=1);

namespace App\MapPoints;

use App\Enums\Locality;
use App\Enums\OpeningFilter;
use App\Enums\VenueType;
use App\Framework\Support\StandardTypes;
use RuntimeException;
use UnexpectedValueException;

/**
 * A class to retrieve cache files of `Chunks` of map points.
 *
 * A `Chunk` is a pre-calculated array of map points for a geographical "rectangle", the specified zoom level, the
 * specified set of filters, and for the current day-of-week and time interval (if openNow filter is enabled),
 * `json_encode`d in a cache file. `Chunks` tesselate with the size and location of the "rectangles" vary per zoom level
 * and are configured in `./config/`mapZoomLevelProperties`. The width and height of `Chunks` are specified by
 * `latChunkSize` and `lngChunkSize` respectively, and the number of decimals in the filename is specified by
 * `chunkDecimals`.
 *
 * The start point of `Chunks` is set by `self::COVERAGE['lat_min']` and `['lng_min']`, and `Chunks` continue Eastward
 * and Southward until `['lat_max']` and `['lng_max']` are met or exceeded.
 *
 * @phpstan-import-type NonNegInt from StandardTypes
 * @phpstan-import-type MapZoom from StandardTypes
 * @phpstan-import-type DayOfWeek from StandardTypes
 */
final class MapCacheFileManager
{
    private const array COVERAGE = [ // Covering the UK
        'lat_min' => 49,
        'lat_max' => 61,
        'lng_min' => -9,
        'lng_max' => 2,
    ];

    private const string CACHE_FILE_NAMESPACE = 'map';

    /**
     * Get an array points from cache files for the specified geographical "rectangle", the specified zoom level, and
     * the specified filters.
     *
     * @param list<VenueType> $types
     * @param MapZoom $zoom
     * @param NonNegInt $chunkDecimals
     * @return list<MapPoint>
     */
    public static function getPoints(
        float $lat1,
        float $lat2,
        float $lng1,
        float $lng2,
        array $types,
        OpeningFilter $openingFilter,
        int $zoom,
        float $latChunkSize,
        float $lngChunkSize,
        int $chunkDecimals,
    ): array {
        $chunks = self::getChunks(
            lat1: $lat1,
            lat2: $lat2,
            lng1: $lng1,
            lng2: $lng2,
            types: $types,
            openingFilter: $openingFilter,
            zoom: $zoom,
            latChunkSize: $latChunkSize,
            lngChunkSize: $lngChunkSize,
            chunkDecimals: $chunkDecimals,
        );

        return self::getPointsFromChunks(
            lat1: $lat1,
            lat2: $lat2,
            lng1: $lng1,
            lng2: $lng2,
            chunks: $chunks,
        );
    }

    /**
     * From an array of `Chunks`, return only the point that are within the specified geographical "rectangle".
     *
     * @param list<list<MapPoint>> $chunks
     * @return list<MapPoint>
     */
    private static function getPointsFromChunks(float $lat1, float $lat2, float $lng1, float $lng2, array $chunks): array
    {
        return array_values(array_filter(
            array: array_merge(...$chunks),
            callback: static fn (MapPoint $mapPoint): bool => $mapPoint->lat > $lat1
                && $mapPoint->lat <= $lat2
                && $mapPoint->lng > $lng1
                && $mapPoint->lng < $lng2,
        ));
    }

    /**
     * Get an array of `Chunks` for the passed zoom level and filters that overlap with the passed "rectangle".
     *
     * @param list<VenueType> $types
     * @param MapZoom $zoom
     * @param NonNegInt $chunkDecimals
     * @return list<list<MapPoint>>
     */
    private static function getChunks(
        float $lat1,
        float $lat2,
        float $lng1,
        float $lng2,
        array $types,
        OpeningFilter $openingFilter,
        int $zoom,
        float $latChunkSize,
        float $lngChunkSize,
        int $chunkDecimals,
    ): array {
        $chunks = [];

        $cacheFileBase = self::determineCacheFileBase(
            zoom: $zoom,
            types: $types,
            openingFilter: $openingFilter,
            locality: Locality::UnitedKingdom,
        );

        $mapBounds = self::determineChunkBounds(
            lat1: $lat1,
            lat2: $lat2,
            lng1: $lng1,
            lng2: $lng2,
            latChunkSize: $latChunkSize,
            lngChunkSize: $lngChunkSize,
        );

        $runningLat = $mapBounds->latMin;

        // From the Northern-most, Western-most `Chunk` that overlaps with the given rectangle, loop Southwards and Eastwards
        // until the whole rectangle is covered
        while ($runningLat < $mapBounds->latMax) {
            $runningLng = $mapBounds->lngMin;

            while ($runningLng < $mapBounds->lngMax) {
                $cacheFile = self::getCacheFile(
                    cacheFileBase: $cacheFileBase,
                    lat: $runningLat,
                    lng: $runningLng,
                    decimals: $chunkDecimals,
                );

                $chunks[] = self::readChunk($cacheFile);
                $runningLng += $lngChunkSize;
            }

            $runningLat += $latChunkSize;
        }

        return $chunks;
    }

    /**
     * The points in a cache file. None when there is no such file, as a rectangle without venues has none.
     *
     * @return list<MapPoint>
     */
    private static function readChunk(string $cacheFile): array
    {
        if (!file_exists($cacheFile)) {
            return [];
        }

        $content = file_get_contents($cacheFile);

        if ($content === false) {
            throw new RuntimeException("Can't read {$cacheFile}");
        }

        $chunk = json_decode(json: $content, associative: true);

        if (!is_array($chunk)) {
            throw new UnexpectedValueException("Not a list of map points: {$cacheFile}");
        }

        return array_map(MapPointJson::decode(...), array_values($chunk));
    }

    /**
     * Determine the appropriate minimum and maximum Latitude and Longitude of `Chunks` that overlap with the pass rectangle.
     */
    private static function determineChunkBounds(float $lat1, float $lat2, float $lng1, float $lng2, float $latChunkSize, float $lngChunkSize): MapBounds
    {
        if ($lat1 < self::COVERAGE['lat_min']) {
            $chunkLatMin = self::COVERAGE['lat_min'];
        } else {
            $chunkLatMin = floor(($lat1 - self::COVERAGE['lat_min']) / $latChunkSize) * $latChunkSize + self::COVERAGE['lat_min'];
        }

        if ($lng1 < self::COVERAGE['lng_min']) {
            $chunkLngMin = self::COVERAGE['lng_min'];
        } else {
            $chunkLngMin = floor(($lng1 - self::COVERAGE['lng_min']) / $lngChunkSize) * $lngChunkSize + self::COVERAGE['lng_min'];
        }

        $chunkLatMax = min(self::COVERAGE['lat_max'], $lat2);
        $chunkLngMax = min(self::COVERAGE['lng_max'], $lng2);

        return MapBounds::of(
            latMin: $chunkLatMin,
            latMax: $chunkLatMax,
            lngMin: $chunkLngMin,
            lngMax: $chunkLngMax,
        );
    }

    /**
     * Determine the location base for cache files from the passed zoom level and filters.
     *
     * @param list<VenueType> $types
     * @param MapZoom $zoom
     * @return non-empty-string
     */
    private static function determineCacheFileBase(int $zoom, array $types, OpeningFilter $openingFilter, Locality $locality): string
    {
        $typesString = VenueType::typesToString($types);

        if ($openingFilter === OpeningFilter::AnyTime) {
            return self::buildCacheFileBase(
                zoom: $zoom,
                typesString: $typesString,
                openingFilter: OpeningFilter::AnyTime,
                day: null,
                time: null,
            );
        }

        $now = $locality->now();
        $day = (int) $now->format('w');     // 0 - 6
        $currentTime = $now->format('H:i'); // 09:05
        $cacheFileTime = self::getCacheFileTime($typesString, $day, $currentTime);

        return self::buildCacheFileBase(
            zoom: $zoom,
            typesString: $typesString,
            openingFilter: OpeningFilter::OpenNow,
            day: $day,
            time: $cacheFileTime,
        );
    }

    /**
     * @param MapZoom $zoom
     * @param non-empty-string $typesString
     * @param ?DayOfWeek $day
     * @param ?non-empty-string $time
     * @return non-empty-string
     */
    private static function buildCacheFileBase(int $zoom, string $typesString, OpeningFilter $openingFilter, ?int $day, ?string $time): string
    {
        $openNowString = $openingFilter === OpeningFilter::OpenNow
            ? 'opennow=' . ($day ?? '') . '_' . ($time ?? '')
            : '';

        return CACHE_FILE_PATH . '/' . self::CACHE_FILE_NAMESPACE . "/zoom={$zoom}//types={$typesString}/{$openNowString}";
    }

    /**
     * Get the time of the cache files that cover the current time.
     *
     * @param non-empty-string $typesString
     * @param DayOfWeek $day
     * @param non-empty-string $currentTime
     * @return non-empty-string
     */
    private static function getCacheFileTime(string $typesString, int $day, string $currentTime): string
    {
        // Load file of opening times
        $openTimesCacheFile = self::getOpenTimesCacheFile($typesString, $day);
        $content = file_get_contents($openTimesCacheFile);

        if ($content === false) {
            throw new RuntimeException();
        }

        /** @var list<non-empty-string> */
        $openTimes = json_decode(json: $content, associative: true);

        // Progress through the list of opening times until current time is reached
        $index = 0;

        while ($currentTime > $openTimes[$index]) {
            ++$index;
        }

        if ($index > 0) {
            --$index;
        }

        return $openTimes[$index];
    }

    /**
     * Get location of a cache file.
     *
     * @param non-empty-string $cacheFileBase
     * @param NonNegInt $decimals
     * @return non-empty-string
     */
    private static function getCacheFile(string $cacheFileBase, float $lat, float $lng, int $decimals): string
    {
        return $cacheFileBase . '/lat=' . round($lat, $decimals) . '/lng=' . round($lng, $decimals);
    }

    /**
     * Get the location of the cache file listing times for the passed day and filters.
     *
     * These times mark when at least one Venue opens or closes.
     *
     * @param non-empty-string $typesString
     * @param DayOfWeek $day
     * @return non-empty-string
     */
    private static function getOpenTimesCacheFile(string $typesString, int $day): string
    {
        return CACHE_FILE_PATH . '/' . self::CACHE_FILE_NAMESPACE . '/relevantTimes_' . $typesString . '_' . $day;
    }
}
