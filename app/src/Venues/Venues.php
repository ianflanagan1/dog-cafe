<?php

declare(strict_types=1);

namespace App\Venues;

use App\Enums\VenueOrderBy;
use App\Framework\Support\StandardTypes;

/**
 * Every venue on the site.
 *
 * @phpstan-import-type PosInt from StandardTypes
 * @phpstan-import-type NonNegInt from StandardTypes
 */
interface Venues
{
    /**
     * @param non-empty-string $extId
     */
    public function findDetailsByExtId(string $extId): ?VenueDetails;

    /**
     * @param non-empty-string $humanUrl
     */
    public function findDetailsByHumanUrl(string $humanUrl): ?VenueDetails;

    /**
     * @param non-empty-string $extId
     */
    public function findSummary(string $extId): ?VenueSummary;

    /**
     * @param non-empty-string $extId
     * @return ?PosInt
     */
    public function findId(string $extId): ?int;

    /**
     * How many venues the search finds.
     *
     * @return NonNegInt
     */
    public function count(VenueSearch $venueSearch): int;

    /**
     * One page of the venues the search finds.
     *
     * @param PosInt $page From 1
     * @param PosInt $pageSize
     * @return list<VenueSummary>
     */
    public function page(VenueSearch $venueSearch, VenueOrderBy $venueOrderBy, int $page, int $pageSize): array;

    /**
     * Where all the venues the search finds are, from north to south.
     *
     * @return list<VenueLocation>
     */
    public function locations(VenueSearch $venueSearch): array;
}
