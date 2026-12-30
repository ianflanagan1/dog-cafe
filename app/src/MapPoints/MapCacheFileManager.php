<?php

declare(strict_types=1);

namespace App\MapPoints;

use App\Enums\OpeningFilter;
use App\Enums\VenueType;
use App\Framework\Support\StandardTypes;
use App\OpeningHours\LocalTime;
use IanFlanagan\PhpFiles\FileReadFailure;
use IanFlanagan\PhpFiles\LocalFiles;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpValueCollections\ImmutableList;
use RuntimeException;
use UnexpectedValueException;

/**
 * A class to retrieve cache files of `Chunks` of map points.
 *
 * A `Chunk` is a pre-calculated array of map points for a geographical "rectangle", the specified zoom level, the
 * specified set of filters, and for the current day-of-week and time interval (if openNow filter is enabled),
 * `json_encode`d in a cache file. `Chunks` tesselate with the size and location of the "rectangles" vary per zoom level
 * and are configured in `ZoomLevel`. The width and height of `Chunks` are specified by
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
final readonly class MapCacheFileManager
{
    private const array COVERAGE = [ // Covering the UK
        'lat_min' => 49,
        'lat_max' => 61,
        'lng_min' => -9,
        'lng_max' => 2,
    ];

    private const string CACHE_FILE_NAMESPACE = 'map';

    /**
     * @param non-empty-string $directory Where the cache files are, without a trailing slash
     */
    public function __construct(
        private LocalFiles $localFiles,
        private string $directory,
    ) {
    }

    /**
     * Get an array points from cache files for the specified geographical "rectangle", the specified zoom level, and
     * the specified filters.
     *
     * @param ImmutableList<VenueType> $types
     * @param MapZoom $zoom
     * @param NonNegInt $chunkDecimals
     * @return ImmutableList<MapPoint>
     */
    public function getPoints(
        float $lat1,
        float $lat2,
        float $lng1,
        float $lng2,
        ImmutableList $types,
        OpeningFilter $openingFilter,
        LocalTime $localTime,
        int $zoom,
        float $latChunkSize,
        float $lngChunkSize,
        int $chunkDecimals,
    ): ImmutableList {
        $chunks = $this->getChunks(
            lat1: $lat1,
            lat2: $lat2,
            lng1: $lng1,
            lng2: $lng2,
            types: $types,
            openingFilter: $openingFilter,
            localTime: $localTime,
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
     * @param ImmutableList<ImmutableList<MapPoint>> $chunks
     * @return ImmutableList<MapPoint>
     */
    private static function getPointsFromChunks(float $lat1, float $lat2, float $lng1, float $lng2, ImmutableList $chunks): ImmutableList
    {
        return ImmutableList::flatten($chunks)->filter(
            static fn (MapPoint $mapPoint): bool => $mapPoint->lat > $lat1
                && $mapPoint->lat <= $lat2
                && $mapPoint->lng > $lng1
                && $mapPoint->lng < $lng2,
        );
    }

    /**
     * Determine the appropriate minimum and maximum Latitude and Longitude of `Chunks` that overlap with the pass rectangle.
     */
    private static function determineChunkBounds(float $lat1, float $lat2, float $lng1, float $lng2, float $latChunkSize, float $lngChunkSize): MapBounds
    {
        return MapBounds::of(
            latMin: self::chunkStart(
                degrees: $lat1,
                coverageStart: self::COVERAGE['lat_min'],
                chunkSize: $latChunkSize,
            ),
            latMax: min(self::COVERAGE['lat_max'], $lat2),
            lngMin: self::chunkStart(
                degrees: $lng1,
                coverageStart: self::COVERAGE['lng_min'],
                chunkSize: $lngChunkSize,
            ),
            lngMax: min(self::COVERAGE['lng_max'], $lng2),
        );
    }

    /**
     * Where the `Chunk` that holds the coordinate starts: the first `Chunk` for one before the area covered.
     */
    private static function chunkStart(float $degrees, int $coverageStart, float $chunkSize): float
    {
        $chunksBefore = floor((max($degrees, $coverageStart) - $coverageStart) / $chunkSize);

        return $chunksBefore * $chunkSize + $coverageStart;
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
     * The times that the JSON lists. None when it isn't a list of them.
     *
     * @return ImmutableList<non-empty-string>
     */
    private static function timesIn(string $json): ImmutableList
    {
        $items = json_decode(
            json: $json,
            associative: null,
            flags: JSON_OBJECT_AS_ARRAY,
        );
        $times = [];

        foreach (is_array($items) ? $items : [] as $item) {
            if (!is_string($item) || $item === '') {
                return ImmutableList::empty();
            }

            $times[] = $item;
        }

        return ImmutableList::fromArray($times);
    }

    /**
     * Get an array of `Chunks` for the passed zoom level and filters that overlap with the passed "rectangle".
     *
     * @param ImmutableList<VenueType> $types
     * @param MapZoom $zoom
     * @param NonNegInt $chunkDecimals
     * @return ImmutableList<ImmutableList<MapPoint>>
     */
    private function getChunks(
        float $lat1,
        float $lat2,
        float $lng1,
        float $lng2,
        ImmutableList $types,
        OpeningFilter $openingFilter,
        LocalTime $localTime,
        int $zoom,
        float $latChunkSize,
        float $lngChunkSize,
        int $chunkDecimals,
    ): ImmutableList {
        $chunks = [];

        $cacheFileBase = $this->determineCacheFileBase(
            zoom: $zoom,
            types: $types,
            openingFilter: $openingFilter,
            localTime: $localTime,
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

                $chunks[] = $this->readChunk($cacheFile);
                $runningLng += $lngChunkSize;
            }

            $runningLat += $latChunkSize;
        }

        return ImmutableList::fromArray($chunks);
    }

    /**
     * The points in a cache file. None when there is no such file, as a rectangle without venues has none.
     *
     * @return ImmutableList<MapPoint>
     */
    private function readChunk(string $cacheFile): ImmutableList
    {
        $result = $this->localFiles->read($cacheFile);

        if ($result instanceof Failure) {
            return $result->error === FileReadFailure::Missing
                ? ImmutableList::empty()
                : throw new RuntimeException("Can't read {$cacheFile}: {$result->error->name}");
        }

        $chunk = json_decode(
            json: $result->value,
            associative: null,
            flags: JSON_OBJECT_AS_ARRAY,
        );

        if (!is_array($chunk)) {
            throw new UnexpectedValueException("Not a list of map points: {$cacheFile}");
        }

        return ImmutableList::fromArray(array_values($chunk))->map(MapPointJson::decode(...));
    }

    /**
     * Determine the location base for cache files from the passed zoom level and filters.
     *
     * @param ImmutableList<VenueType> $types
     * @param MapZoom $zoom
     * @return non-empty-string
     */
    private function determineCacheFileBase(int $zoom, ImmutableList $types, OpeningFilter $openingFilter, LocalTime $localTime): string
    {
        $typesString = VenueType::typesToString($types);

        if ($openingFilter === OpeningFilter::AnyTime) {
            return $this->buildCacheFileBase(
                zoom: $zoom,
                typesString: $typesString,
                openingFilter: OpeningFilter::AnyTime,
                day: null,
                time: null,
            );
        }

        $cacheFileTime = $this->getCacheFileTime(
            typesString: $typesString,
            day: $localTime->day,
            currentTime: $localTime->hoursAndMinutes(),
        );

        return $this->buildCacheFileBase(
            zoom: $zoom,
            typesString: $typesString,
            openingFilter: OpeningFilter::OpenNow,
            day: $localTime->day,
            time: $cacheFileTime,
        );
    }

    /**
     * @param MapZoom $zoom
     * @param ?DayOfWeek $day
     * @param ?non-empty-string $time
     * @return non-empty-string
     */
    private function buildCacheFileBase(int $zoom, string $typesString, OpeningFilter $openingFilter, ?int $day, ?string $time): string
    {
        $openNowString = $openingFilter === OpeningFilter::OpenNow
            ? 'opennow=' . ($day ?? '') . '_' . ($time ?? '')
            : '';

        return $this->directory . '/' . self::CACHE_FILE_NAMESPACE . "/zoom={$zoom}//types={$typesString}/{$openNowString}";
    }

    /**
     * Get the time of the cache files that cover the current time.
     *
     * @param DayOfWeek $day
     * @return non-empty-string
     */
    private function getCacheFileTime(string $typesString, int $day, string $currentTime): string
    {
        // Load file of opening times
        $openTimesCacheFile = $this->getOpenTimesCacheFile($typesString, $day);
        $result = $this->localFiles->read($openTimesCacheFile);

        if ($result instanceof Failure) {
            throw new RuntimeException("Can't read {$openTimesCacheFile}: {$result->error->name}");
        }

        $openTimes = self::timesIn($result->value);
        $earlier = $openTimes->filter(static fn (string $time): bool => strcmp($time, $currentTime) < 0);

        return $earlier->last()
            ?? $openTimes->first()
            ?? throw new RuntimeException("{$openTimesCacheFile} lists no times");
    }

    /**
     * Get the location of the cache file listing times for the passed day and filters.
     *
     * These times mark when at least one Venue opens or closes.
     *
     * @param DayOfWeek $day
     * @return non-empty-string
     */
    private function getOpenTimesCacheFile(string $typesString, int $day): string
    {
        return $this->directory . '/' . self::CACHE_FILE_NAMESPACE . '/relevantTimes_' . $typesString . '_' . $day;
    }
}
