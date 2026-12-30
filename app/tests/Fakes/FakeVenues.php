<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Enums\OpeningFilter;
use App\Enums\VenueOrderBy;
use App\Enums\VenueType;
use App\OpeningHours\Availability;
use App\OpeningHours\OpenState;
use App\Venues\Among;
use App\Venues\InRectangle;
use App\Venues\InTown;
use App\Venues\VenueDetails;
use App\Venues\VenueLocation;
use App\Venues\Venues;
use App\Venues\VenueSearch;
use App\Venues\VenueSummary;
use IanFlanagan\PhpValueCollections\ImmutableList;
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
     * @param ImmutableList<StoredVenue> $venues
     */
    public function __construct(private readonly ImmutableList $venues)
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
        return $this->venues->find(static fn (StoredVenue $storedVenue): bool => $storedVenue->humanUrl() === $humanUrl)?->details();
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
        return max(0, $this->found($venueSearch)->size());
    }

    #[Override]
    public function page(VenueSearch $venueSearch, VenueOrderBy $venueOrderBy, int $page, int $pageSize): ImmutableList
    {
        return $this->found($venueSearch)
            ->drop(($page - 1) * $pageSize)
            ->take($pageSize)
            ->map(static fn (StoredVenue $storedVenue): VenueSummary => $storedVenue->summary());
    }

    #[Override]
    public function locations(VenueSearch $venueSearch): ImmutableList
    {
        return $this->found($venueSearch)
            // To the six decimals the database has, since a list isn't sorted by floats
            ->sortByDescending(static fn (StoredVenue $storedVenue): int => (int) round($storedVenue->lat * 1_000_000))
            ->map(
                static fn (StoredVenue $storedVenue): VenueLocation => VenueLocation::of(
                    extId: $storedVenue->extId(),
                    lat: $storedVenue->lat,
                    lng: $storedVenue->lng,
                ),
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
            $area instanceof Among       => $area->ids->some(static fn (int $id): bool => $id === $storedVenue->id),
            $area instanceof InRectangle => $isCurrent
                && $storedVenue->lat >= $area->mapBounds->latMin && $storedVenue->lat <= $area->mapBounds->latMax
                && $storedVenue->lng >= $area->mapBounds->lngMin && $storedVenue->lng <= $area->mapBounds->lngMax,
        };
    }

    private static function isOfTypes(StoredVenue $storedVenue, VenueSearch $venueSearch): bool
    {
        if ($venueSearch->types->isEmpty() || $venueSearch->types->size() === ImmutableList::fromArray(
            VenueType::cases(),
        )->size()) {
            return true;
        }
        return $storedVenue->types->some(
            static fn (VenueType $type): bool => $venueSearch->types->some(
                static fn (VenueType $wanted): bool => $wanted === $type,
            ),
        );
    }

    private static function isOpen(StoredVenue $storedVenue, VenueSearch $venueSearch): bool
    {
        return match ($venueSearch->openingFilter) {
            OpeningFilter::AnyTime => true,
            OpeningFilter::OpenNow => Availability::at($storedVenue->openingHours, $venueSearch->localTime)->openState === OpenState::Open,
        };
    }

    private function byExtId(string $extId): ?StoredVenue
    {
        return $this->venues->find(static fn (StoredVenue $storedVenue): bool => $storedVenue->extId() === $extId);
    }

    /**
     * @return ImmutableList<StoredVenue>
     */
    private function found(VenueSearch $venueSearch): ImmutableList
    {
        ++$this->searches;

        return $this->venues->filter(
            static fn (StoredVenue $storedVenue): bool => self::isFound($storedVenue, $venueSearch),
        );
    }
}
