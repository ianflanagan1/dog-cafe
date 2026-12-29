<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Enums\OpeningFilter;
use App\Enums\VenueOrderBy;
use App\Enums\VenueType;
use App\Venues\Among;
use App\Venues\InRectangle;
use App\Venues\InTown;
use App\Venues\VenueDetails;
use App\Venues\VenueLocation;
use App\Venues\Venues;
use App\Venues\VenueSearch;
use App\Venues\VenueSummary;
use Override;
use Tests\Fixtures\Listing;
use Tests\Fixtures\StoredVenue;

/**
 * The venues it is given, in the order a list has them, which counts how often it is searched.
 */
final class FakeVenues implements Venues
{
    public private(set) int $searches = 0;

    /**
     * @param list<StoredVenue> $venues
     */
    public function __construct(private readonly array $venues)
    {
    }

    #[Override]
    public function findDetailsByExtId(string $extId): ?VenueDetails
    {
        return $this->byExtId($extId)?->details();
    }

    #[Override]
    public function findDetailsByHumanUrl(string $humanUrl): ?VenueDetails
    {
        return array_find(
            array: $this->venues,
            callback: static fn (StoredVenue $storedVenue): bool => $storedVenue->humanUrl() === $humanUrl,
        )?->details();
    }

    #[Override]
    public function findSummary(string $extId): ?VenueSummary
    {
        return $this->byExtId($extId)?->summary();
    }

    #[Override]
    public function findId(string $extId): ?int
    {
        return $this->byExtId($extId)?->id;
    }

    #[Override]
    public function count(VenueSearch $venueSearch): int
    {
        return count($this->found($venueSearch));
    }

    #[Override]
    public function page(VenueSearch $venueSearch, VenueOrderBy $venueOrderBy, int $page, int $pageSize): array
    {
        return array_map(
            callback: static fn (StoredVenue $storedVenue): VenueSummary => $storedVenue->summary(),
            array: array_slice(
                array: $this->found($venueSearch),
                offset: ($page - 1) * $pageSize,
                length: $pageSize,
                preserve_keys: false,
            ),
        );
    }

    #[Override]
    public function locations(VenueSearch $venueSearch): array
    {
        $found = $this->found($venueSearch);
        usort(
            array: $found,
            callback: static fn (StoredVenue $a, StoredVenue $b): int => $b->lat <=> $a->lat,
        );

        return array_map(
            callback: static fn (StoredVenue $storedVenue): VenueLocation => VenueLocation::of(
                extId: $storedVenue->extId(),
                lat: $storedVenue->lat,
                lng: $storedVenue->lng,
            ),
            array: $found,
        );
    }

    private static function isFound(StoredVenue $storedVenue, VenueSearch $venueSearch): bool
    {
        return self::isInArea($storedVenue, $venueSearch)
            && self::isOfTypes($storedVenue, $venueSearch)
            && self::isOpen($storedVenue, $venueSearch);
    }

    private static function isInArea(StoredVenue $storedVenue, VenueSearch $venueSearch): bool
    {
        $area = $venueSearch->venueArea;
        $isCurrent = $storedVenue->listing === Listing::Current;

        return match (true) {
            $area instanceof InTown      => $isCurrent && $storedVenue->townId === $area->townId,
            $area instanceof Among       => in_array(
                needle: $storedVenue->id,
                haystack: $area->ids,
                strict: true,
            ),
            $area instanceof InRectangle => $isCurrent
                && $storedVenue->lat >= $area->mapBounds->latMin && $storedVenue->lat <= $area->mapBounds->latMax
                && $storedVenue->lng >= $area->mapBounds->lngMin && $storedVenue->lng <= $area->mapBounds->lngMax,
        };
    }

    private static function isOfTypes(StoredVenue $storedVenue, VenueSearch $venueSearch): bool
    {
        if ($venueSearch->types === [] || count($venueSearch->types) === count(VenueType::cases())) {
            return true;
        }
        return array_any(
            array: $storedVenue->types,
            callback: static fn (VenueType $type): bool => in_array(
                needle: $type,
                haystack: $venueSearch->types,
                strict: true,
            ),
        );
    }

    private static function isOpen(StoredVenue $storedVenue, VenueSearch $venueSearch): bool
    {
        $today = $storedVenue->openingHours->byDay[$venueSearch->localTime->day] ?? null;
        $time = $venueSearch->localTime->time;

        return match ($venueSearch->openingFilter) {
            OpeningFilter::AnyTime => true,
            OpeningFilter::OpenNow => $today !== null && $today->opens . ':00' <= $time && $time <= $today->closes . ':00',
        };
    }

    private function byExtId(string $extId): ?StoredVenue
    {
        return array_find($this->venues, static fn (StoredVenue $storedVenue): bool => $storedVenue->extId() === $extId);
    }

    /**
     * @return list<StoredVenue>
     */
    private function found(VenueSearch $venueSearch): array
    {
        ++$this->searches;

        return array_values(array_filter(
            array: $this->venues,
            callback: static fn (StoredVenue $storedVenue): bool => self::isFound($storedVenue, $venueSearch),
        ));
    }
}
