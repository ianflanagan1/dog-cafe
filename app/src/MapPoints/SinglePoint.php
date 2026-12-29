<?php

declare(strict_types=1);

namespace App\MapPoints;

use Override;

/**
 * One venue.
 */
final readonly class SinglePoint implements MapPoint
{
    /**
     * @param non-empty-string $extId
     */
    private function __construct(
        #[Override]
        public float $lat,
        #[Override]
        public float $lng,
        public string $extId,
    ) {
    }

    /**
     * @param non-empty-string $extId
     */
    public static function of(float $lat, float $lng, string $extId): self
    {
        return new self(
            lat: $lat,
            lng: $lng,
            extId: $extId,
        );
    }
}
