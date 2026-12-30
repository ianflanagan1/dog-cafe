<?php

declare(strict_types=1);

namespace App\Venues;

use App\Enums\VenueType;
use App\OpeningHours\OpeningHours;
use IanFlanagan\PhpResultType\Value;
use IanFlanagan\PhpValueCollections\ImmutableList;

/**
 * What a list of venues shows of each.
 */
final readonly class VenueSummary implements Value
{
    /**
     * @param non-empty-string $extId
     * @param non-empty-string $name
     * @param non-empty-string|NotRecorded $image
     * @param ImmutableList<VenueType> $types
     */
    private function __construct(
        public string $extId,
        public string $name,
        public string|NotRecorded $image,
        public ImmutableList $types,
        public OpeningHours $openingHours,
    ) {
    }

    /**
     * @param non-empty-string $extId
     * @param non-empty-string $name
     * @param non-empty-string|NotRecorded $image
     * @param ImmutableList<VenueType> $types
     */
    public static function of(
        string $extId,
        string $name,
        string|NotRecorded $image,
        ImmutableList $types,
        OpeningHours $openingHours,
    ): self {
        return new self(
            extId: $extId,
            name: $name,
            image: $image,
            types: $types,
            openingHours: $openingHours,
        );
    }
}
