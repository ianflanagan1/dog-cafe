<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Locality;
use App\Enums\VenueOrderBy;
use App\Enums\VenueType;
use App\Framework\Database\GenericRepository;
use App\Framework\Database\SqlWhere;
use App\Framework\Support\StandardTypes;
use App\Models\Venue;
use App\Repositories\VenueHydrator;
use App\Repositories\VenueRepository;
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
        $venue['types'] = array_column($venue['types'], 'value');
        return $venue;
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
        bool $openNow,
        VenueOrderBy $venueOrderBy,
    ): array {
        // "Dynamic" queries depend on variables lke current day/time etc.
        if ($openNow) {
            return $this->getForDynamicState($townId, $page, $pageSize, $types, $openNow, $venueOrderBy);
        }

        $totalPages = $this->getTotalPages($townId, $pageSize, $types, $openNow, $where);

        // If we already know there are no items, return empty
        if (!GenericRepository::pageHasItems($totalPages, $page)) {
            return [$totalPages, []];
        }

        // Otherwise, retrieve items
        $items = $this->getItems($townId, $page, $pageSize, $types, $openNow, $venueOrderBy, $where);

        return [$totalPages, $items];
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
        sort($typeValues);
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
        sort($typeValues);
        $typesStr = implode('_', $typeValues);

        return "venueListItems.{$townId}.{$typesStr}.{$venueOrderBy->value}.{$pageSize}.{$page}";
    }

    /**
     * Handles dynamic queries (e.g. affected by current day/time).
     *
     * TODO: Currently this bypasses cache because `$openNow` depends on current time vs the Venue opening/closing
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
        bool $openNow,
        VenueOrderBy $venueOrderBy,
    ): array {

        [$totalPages, $items] = $this->venueRepository->getVenuePageRawForList(
            $townId,
            $page,
            $pageSize,
            $types,
            $openNow,
            $venueOrderBy
        );

        $processed = array_map(VenueHydrator::processTypes(...), $items);
        $processed = array_map(fn (array $v): array => VenueHydrator::processOpeningTimes($v, Locality::UnitedKingdom), $processed);

        return [$totalPages, $processed];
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
        bool $openNow,
        ?SqlWhere &$sqlWhere,
    ): int {
        // Check cache
        $cacheKey = $this->buildTotalPagesCacheKey($townId, $pageSize, $types);
        $totalPages = $this->cache->get($cacheKey);

        assert(
            $totalPages === null || (is_int($totalPages) && $totalPages >= 0),
            '$totalPages (from cache) must be null or a non-negative int'
        );

        if ($totalPages !== null) {
            return $totalPages;
        }

        // Otherwise, get from database and save to cache
        $sqlWhere ??= VenueRepository::getWhereForList($townId, $types, $openNow);

        return $this->totalPagesRefreshCache(
            $cacheKey,
            $pageSize,
            $sqlWhere,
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
        bool $openNow,
        VenueOrderBy $venueOrderBy,
        ?SqlWhere &$sqlWhere,
    ): array {
        // Check cache
        $cacheKey = $this->buildItemsCacheKey($townId, $page, $pageSize, $types, $venueOrderBy);
        $items = $this->cache->get($cacheKey);

        assert(
            $items === null
            || (is_string($items) && $items !== ''),
            '$items (from cache) must be null or a string'
        );

        if ($items !== null) {
            /** @var list<VenueMinimalForCache> */
            $items = json_decode(json: $items, associative: true);

            // Otherwise, get from database and save to cache
        } else {
            $sqlWhere ??= VenueRepository::getWhereForList($townId, $types, $openNow);

            $items = $this->itemsRefreshCache(
                $cacheKey,
                $page,
                $pageSize,
                $sqlWhere,
                $venueOrderBy,
            );
        }

        // Determine "open" status and "opening at" or "closing at" message
        return array_map(fn (array $v): array => VenueHydrator::processOpeningTimes($v, Locality::UnitedKingdom), $items);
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
            $page,
            $pageSize,
            $sqlWhere,
            $venueOrderBy,
        );

        $items = array_map(VenueHydrator::processTypes(...), $rows);
        $this->cache->set($itemsCacheKey, json_encode($items), self::TTL);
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
        $result = $this->venueRepository->getTotalPages($pageSize, $sqlWhere);
        $this->cache->set($totalPageCacheKey, $result, self::TTL);
        return $result;
    }
}
