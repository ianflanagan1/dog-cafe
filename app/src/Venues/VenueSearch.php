<?php

declare(strict_types=1);

namespace App\Venues;

use App\Enums\OpeningFilter;
use App\Enums\VenueType;
use App\OpeningHours\LocalTime;
use IanFlanagan\PhpResultType\Value;

/**
 * Which venues someone asks for. No type means any type, as every type does.
 */
final readonly class VenueSearch implements Value
{
    /**
     * @param list<VenueType> $types
     */
    private function __construct(
        public VenueArea $venueArea,
        public array $types,
        public OpeningFilter $openingFilter,
        public LocalTime $localTime,
    ) {
    }

    /**
     * @param list<VenueType> $types
     */
    public static function of(
        VenueArea $venueArea,
        array $types,
        OpeningFilter $openingFilter,
        LocalTime $localTime,
    ): self {
        return new self(
            venueArea: $venueArea,
            types: $types,
            openingFilter: $openingFilter,
            localTime: $localTime,
        );
    }
}
