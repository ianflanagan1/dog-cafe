<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Locality;
use App\Enums\OpeningFilter;
use App\Enums\VenueOrderBy;
use App\Enums\VenueType;
use App\Framework\Database\GenericRepository;
use App\Framework\Database\SqlWhere;
use App\Framework\Support\StandardTypes;
use App\Models\Venue;
use App\OpeningHours\LocalTime;
use App\Repositories\VenueHydrator;
use App\Repositories\VenueRepository;
use IanFlanagan\PhpClock\Clock;
use Psr\SimpleCache\CacheInterface;

/**
 * Service responsible for fetching lists of venues with caching.
 *
 * Implements logic to:
 *  - Check cache for total pages and items separately
 *  - Retrieve data from the database if cache misses occur
 *  - Process results and save them back to the cache
 *  - Return a `VenuePage` array consisting of total page count, and a list of processed venue data
 *
 * @phpstan-import-type PosInt from StandardTypes
 * @phpstan-import-type NonNegInt from StandardTypes
 * @phpstan-import-type VenueMinimalForHtml from Venue
 * @phpstan-import-type VenueMinimalForCache from Venue
 * @phpstan-import-type VenueMinimalForJson from Venue
 * @phpstan-import-type VenuePage from VenueRepository
 */
final readonly class ListVenuePageService
{
    private const int TTL = 604800; // 1 week

    public function __construct(
        private CacheInterface $cache,
        private VenueRepository $venueRepository,
        private Clock $clock,
    ) {
    }

    /**
     * Process the `types` array of a post-cache Venue, ready for outputting in JSON format.
     *
     * @param VenueMinimalForHtml $venue
     * @return VenueMinimalForJson
     */
    public static function processForJson(array $venue): array
    {
        return [...$venue, 'types' => array_column($venue['types'], 'value')];
    }

    /**
     * Get a `VenuePage` array consisting of total page count, and a list of processed venue data.
     *
     * @param PosInt $townId
     * @param PosInt $page
     * @param PosInt $pageSize
     * @param list<VenueType> $types
     * @return VenuePage
     */
    public function get(
        int $townId,
        int $page,
        int $pageSize,
        array $types,
        OpeningFilter $openingFilter,
        VenueOrderBy $venueOrderBy,
    ): array {
        $localTime = LocalTime::at($this->clock->now(), Locality::UnitedKingdom);

        // "Dynamic" queries depend on variables lke current day/time etc.
        if ($openingFilter === OpeningFilter::OpenNow) {
            return $this->getForDynamicState(
                townId: $townId,
                page: $page,
                pageSize: $pageSize,
                types: $types,
                openingFilter: $openingFilter,
                venueOrderBy: $venueOrderBy,
                localTime: $localTime,
            );
        }

        $totalPages = $this->getTotalPages(
            townId: $townId,
            pageSize: $pageSize,
            types: $types,
            openingFilter: $openingFilter,
            localTime: $localTime,
        );

        // If we already know there are no items, return empty
        if (!GenericRepository::pageHasItems($totalPages, $page)) {
            return ['total_pages' => $totalPages, 'venues' => []];
        }

        // Otherwise, retrieve items
        $items = $this->getItems(
            townId: $townId,
            page: $page,
            pageSize: $pageSize,
            types: $types,
            openingFilter: $openingFilter,
            venueOrderBy: $venueOrderBy,
            localTime: $localTime,
        );

        return ['total_pages' => $totalPages, 'venues' => $items];
    }

    /**
     * @param PosInt $townId
     * @param PosInt $pageSize
     * @param list<VenueType> $types
     * @return non-empty-string
     */
    private function buildTotalPagesCacheKey(int $townId, int $pageSize, array $types): string
    {
        $typeValues = array_map(fn (VenueType $venueType): int => $venueType->value, $types);
        sort($typeValues, SORT_NUMERIC);
        $typesStr = implode('_', $typeValues);

        return "venueListTotalPages.{$townId}.{$typesStr}.{$pageSize}";
    }

    /**
     * @param PosInt $townId
     * @param PosInt $page
     * @param PosInt $pageSize
     * @param list<VenueType> $types
     * @return non-empty-string
     */
    private function buildItemsCacheKey(int $townId, int $page, int $pageSize, array $types, VenueOrderBy $venueOrderBy): string
    {
        $typeValues = array_map(fn (VenueType $venueType): int => $venueType->value, $types);
        sort($typeValues, SORT_NUMERIC);
        $typesStr = implode('_', $typeValues);

        return "venueListItems.{$townId}.{$typesStr}.{$venueOrderBy->value}.{$pageSize}.{$page}";
    }

    /**
     * Handles dynamic queries (e.g. affected by current day/time).
     *
     * TODO: Currently this bypasses cache because the result depends on current time vs the Venue opening/closing
     * times, but this can be improved. We already record the "steps" of opening times for each map zone in the
     * `relevantTimes_` cache files used by`MapPointsService` class `getOpenTimesCacheLocation()` method. We can do the
     * same for each city
     *
     * @param PosInt $townId
     * @param PosInt $page
     * @param PosInt $pageSize
     * @param list<VenueType> $types
     * @return VenuePage
     */
    private function getForDynamicState(
        int $townId,
        int $page,
        int $pageSize,
        array $types,
        OpeningFilter $openingFilter,
        VenueOrderBy $venueOrderBy,
        LocalTime $localTime,
    ): array {

        ['total_pages' => $totalPages, 'venues' => $items] = $this->venueRepository->getVenuePageRawForList(
            townId: $townId,
            page: $page,
            pageSize: $pageSize,
            types: $types,
            openingFilter: $openingFilter,
            venueOrderBy: $venueOrderBy,
            localTime: $localTime,
        );

        $processed = array_map(VenueHydrator::processTypes(...), $items);
        $processed = array_map(
            callback: fn (array $v): array => VenueHydrator::processOpeningTimes($v, $localTime),
            array: $processed,
        );

        return ['total_pages' => $totalPages, 'venues' => $processed];
    }

    /**
     * @param PosInt $townId
     * @param PosInt $pageSize
     * @param list<VenueType> $types
     * @return NonNegInt
     */
    private function getTotalPages(
        int $townId,
        int $pageSize,
        array $types,
        OpeningFilter $openingFilter,
        LocalTime $localTime,
    ): int {
        // Check cache
        $cacheKey = $this->buildTotalPagesCacheKey(
            townId: $townId,
            pageSize: $pageSize,
            types: $types,
        );
        $totalPages = $this->cache->get($cacheKey);

        if (is_int($totalPages) && $totalPages >= 0) {
            return $totalPages;
        }

        // Otherwise, get from database and save to cache
        $sqlWhere = VenueRepository::getWhereForList(
            townId: $townId,
            types: $types,
            openingFilter: $openingFilter,
            localTime: $localTime,
        );

        return $this->totalPagesRefreshCache(
            totalPageCacheKey: $cacheKey,
            pageSize: $pageSize,
            sqlWhere: $sqlWhere,
        );
    }

    /**
     * @param PosInt $townId
     * @param PosInt $page
     * @param PosInt $pageSize
     * @param list<VenueType> $types
     * @return list<VenueMinimalForHtml>
     */
    private function getItems(
        int $townId,
        int $page,
        int $pageSize,
        array $types,
        OpeningFilter $openingFilter,
        VenueOrderBy $venueOrderBy,
        LocalTime $localTime,
    ): array {
        // Check cache
        $cacheKey = $this->buildItemsCacheKey(
            townId: $townId,
            page: $page,
            pageSize: $pageSize,
            types: $types,
            venueOrderBy: $venueOrderBy,
        );
        $items = $this->cache->get($cacheKey);

        if (is_string($items) && $items !== '') {
            /** @var list<VenueMinimalForCache> */
            $items = json_decode(
                json: $items,
                associative: true,
                flags: JSON_THROW_ON_ERROR,
            );

            // Otherwise, get from database and save to cache
        } else {
            $sqlWhere = VenueRepository::getWhereForList(
                townId: $townId,
                types: $types,
                openingFilter: $openingFilter,
                localTime: $localTime,
            );

            $items = $this->itemsRefreshCache(
                itemsCacheKey: $cacheKey,
                page: $page,
                pageSize: $pageSize,
                sqlWhere: $sqlWhere,
                venueOrderBy: $venueOrderBy,
            );
        }

        // Determine "open" status and "opening at" or "closing at" message
        return array_map(
            callback: fn (array $v): array => VenueHydrator::processOpeningTimes($v, $localTime),
            array: $items,
        );
    }

    /**
     * @param non-empty-string $itemsCacheKey
     * @param PosInt $page
     * @param PosInt $pageSize
     * @return list<VenueMinimalForCache>
     */
    private function itemsRefreshCache(
        string $itemsCacheKey,
        int $page,
        int $pageSize,
        SqlWhere $sqlWhere,
        VenueOrderBy $venueOrderBy,
    ): array {
        $rows = $this->venueRepository->fetch(
            page: $page,
            pageSize: $pageSize,
            sqlWhere: $sqlWhere,
            venueOrderBy: $venueOrderBy,
        );

        $items = array_map(VenueHydrator::processTypes(...), $rows);
        $this->cache->set(
            key: $itemsCacheKey,
            value: json_encode($items, JSON_THROW_ON_ERROR),
            ttl: self::TTL,
        );
        return $items;
    }

    /**
     * @param non-empty-string $totalPageCacheKey
     * @param PosInt $pageSize
     * @return NonNegInt
     */
    private function totalPagesRefreshCache(
        string $totalPageCacheKey,
        int $pageSize,
        SqlWhere $sqlWhere,
    ): int {
        $totalPages = $this->venueRepository->getTotalPages($pageSize, $sqlWhere);
        $this->cache->set(
            key: $totalPageCacheKey,
            value: $totalPages,
            ttl: self::TTL,
        );
        return $totalPages;
    }
}
