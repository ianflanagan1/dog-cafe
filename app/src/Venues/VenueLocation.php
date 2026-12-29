<?php

declare(strict_types=1);

namespace App\Venues;

use IanFlanagan\PhpResultType\Value;

/**
 * Where a venue is, for the map.
 */
final readonly class VenueLocation implements Value
{
    /**
     * @param non-empty-string $extId
     */
    private function __construct(
        public string $extId,
        public float $lat,
        public float $lng,
    ) {
    }

    /**
     * @param non-empty-string $extId
     */
    public static function of(
        string $extId,
        float $lat,
        float $lng,
    ): self {
        return new self(
            extId: $extId,
            lat: $lat,
            lng: $lng,
        );
    }
}
