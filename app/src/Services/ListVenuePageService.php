<?php

declare(strict_types=1);

namespace App\Services;

use App\CachedTexts\CachedTexts;
use App\Enums\Locality;
use App\Enums\OpeningFilter;
use App\Enums\VenueOrderBy;
use App\Enums\VenueType;
use App\Framework\Support\StandardTypes;
use App\Input\InputNumber;
use App\OpeningHours\LocalTime;
use App\Venues\InTown;
use App\Venues\ListedVenue;
use App\Venues\Pages;
use App\Venues\VenueListPage;
use App\Venues\Venues;
use App\Venues\VenueSearch;
use App\Venues\VenueSummary;
use App\Venues\VenueSummaryJson;
use IanFlanagan\PhpClock\Clock;
use IanFlanagan\PhpValueCollections\ImmutableList;

/**
 * Lists the venues of a town, a page at a time. The cache holds how many pages there are and the venues on each, but
 * nothing of a search for those open now, whose answer changes with the time.
 *
 * TODO: That could be cached too. The `relevantTimes_` files that MapCacheFileManager reads record when the answer changes
 * for the map, and each town could have the same.
 *
 * @phpstan-import-type PosInt from StandardTypes
 * @phpstan-import-type NonNegInt from StandardTypes
 */
final readonly class ListVenuePageService
{
    private const int TTL = 604800; // 1 week

    public function __construct(
        private CachedTexts $cachedTexts,
        private Venues $venues,
        private Clock $clock,
    ) {
    }

    /**
     * @param PosInt $townId
     * @param PosInt $page
     * @param PosInt $pageSize
     * @param ImmutableList<VenueType> $types
     */
    public function get(
        int $townId,
        int $page,
        int $pageSize,
        ImmutableList $types,
        OpeningFilter $openingFilter,
        VenueOrderBy $venueOrderBy,
    ): VenueListPage {
        $localTime = LocalTime::at($this->clock->now(), Locality::UnitedKingdom);
        $venueSearch = VenueSearch::of(
            venueArea: InTown::of($townId),
            types: $types,
            openingFilter: $openingFilter,
            localTime: $localTime,
        );

        $totalPages = match ($openingFilter) {
            OpeningFilter::OpenNow => $this->countPages($venueSearch, $pageSize),
            OpeningFilter::AnyTime => $this->cachedTotalPages(
                key: $this->buildTotalPagesCacheKey(
                    townId: $townId,
                    pageSize: $pageSize,
                    types: $types,
                ),
                venueSearch: $venueSearch,
                pageSize: $pageSize,
            ),
        };

        if ($page > $totalPages) {
            return VenueListPage::of($totalPages, ImmutableList::empty());
        }

        $venues = match ($openingFilter) {
            OpeningFilter::OpenNow => $this->venues->page(
                venueSearch: $venueSearch,
                venueOrderBy: $venueOrderBy,
                page: $page,
                pageSize: $pageSize,
            ),
            OpeningFilter::AnyTime => $this->cachedVenues(
                key: $this->buildItemsCacheKey(
                    townId: $townId,
                    page: $page,
                    pageSize: $pageSize,
                    types: $types,
                    venueOrderBy: $venueOrderBy,
                ),
                venueSearch: $venueSearch,
                venueOrderBy: $venueOrderBy,
                page: $page,
                pageSize: $pageSize,
            ),
        };

        return VenueListPage::of(
            totalPages: $totalPages,
            venues: $venues->map(
                static fn (VenueSummary $venueSummary): ListedVenue => ListedVenue::at($venueSummary, $localTime),
            ),
        );
    }

    /**
     * The types in a cache key, the same whatever their order.
     *
     * @param ImmutableList<VenueType> $types
     */
    private static function typesKey(ImmutableList $types): string
    {
        $values = $types
            ->sortBy(static fn (VenueType $venueType): int => $venueType->value)
            ->map(static fn (VenueType $venueType): string => (string) $venueType->value);

        return ImmutableList::join($values, '_');
    }

    /**
     * @param PosInt $townId
     * @param PosInt $pageSize
     * @param ImmutableList<VenueType> $types
     * @return non-empty-string
     */
    private function buildTotalPagesCacheKey(int $townId, int $pageSize, ImmutableList $types): string
    {
        $typesStr = self::typesKey($types);

        return "venueListTotalPages.{$townId}.{$typesStr}.{$pageSize}";
    }

    /**
     * @param PosInt $townId
     * @param PosInt $page
     * @param PosInt $pageSize
     * @param ImmutableList<VenueType> $types
     * @return non-empty-string
     */
    private function buildItemsCacheKey(int $townId, int $page, int $pageSize, ImmutableList $types, VenueOrderBy $venueOrderBy): string
    {
        $typesStr = self::typesKey($types);

        return "venueListItems.{$townId}.{$typesStr}.{$venueOrderBy->value}.{$pageSize}.{$page}";
    }

    /**
     * @param PosInt $pageSize
     * @return NonNegInt
     */
    private function countPages(VenueSearch $venueSearch, int $pageSize): int
    {
        return Pages::count($this->venues->count($venueSearch), $pageSize);
    }

    /**
     * @param non-empty-string $key
     * @param PosInt $pageSize
     * @return NonNegInt
     */
    private function cachedTotalPages(string $key, VenueSearch $venueSearch, int $pageSize): int
    {
        $cached = InputNumber::whole($this->cachedTexts->find($key) ?? '');

        if ($cached !== null && $cached >= 0) {
            return $cached;
        }

        $totalPages = $this->countPages($venueSearch, $pageSize);
        $this->cachedTexts->keep(
            key: $key,
            text: (string) $totalPages,
            seconds: self::TTL,
        );

        return $totalPages;
    }

    /**
     * @param non-empty-string $key
     * @param PosInt $page
     * @param PosInt $pageSize
     * @return ImmutableList<VenueSummary>
     */
    private function cachedVenues(string $key, VenueSearch $venueSearch, VenueOrderBy $venueOrderBy, int $page, int $pageSize): ImmutableList
    {
        $cached = $this->cachedTexts->find($key);
        $venues = $cached !== null ? VenueSummaryJson::decode($cached) : null;

        if ($venues instanceof ImmutableList) {
            return $venues;
        }

        $read = $this->venues->page(
            venueSearch: $venueSearch,
            venueOrderBy: $venueOrderBy,
            page: $page,
            pageSize: $pageSize,
        );
        $this->cachedTexts->keep(
            key: $key,
            text: VenueSummaryJson::encode($read),
            seconds: self::TTL,
        );

        return $read;
    }
}
