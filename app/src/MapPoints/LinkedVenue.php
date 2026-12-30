<?php

declare(strict_types=1);

namespace App\MapPoints;

use App\Framework\Support\StandardTypes;
use App\Venues\VenueLocation;
use IanFlanagan\PhpResultType\Value;
use IanFlanagan\PhpValueCollections\ImmutableList;

/**
 * One of the venues being put on the map, and which of the others are near it.
 *
 * @phpstan-import-type NonNegInt from StandardTypes
 */
final readonly class LinkedVenue implements Value
{
    /**
     * @param NonNegInt $position Among all the venues
     * @param ImmutableList<NonNegInt> $near The positions of those near it
     */
    private function __construct(
        public int $position,
        public VenueLocation $venueLocation,
        public ImmutableList $near,
    ) {
    }

    /**
     * @param NonNegInt $position
     * @param ImmutableList<NonNegInt> $near
     */
    public static function of(int $position, VenueLocation $venueLocation, ImmutableList $near): self
    {
        return new self(
            position: $position,
            venueLocation: $venueLocation,
            near: $near,
        );
    }

    /**
     * Whether the venue at the position is near this one.
     */
    public function isNear(int $position): bool
    {
        return $this->near->some(static fn (int $other): bool => $other === $position);
    }
}
