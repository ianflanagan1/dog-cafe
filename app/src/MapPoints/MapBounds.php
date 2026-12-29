<?php

declare(strict_types=1);

namespace App\MapPoints;

use IanFlanagan\PhpResultType\Value;

/**
 * A rectangle of the map.
 */
final readonly class MapBounds implements Value
{
    private function __construct(
        public float $latMin,
        public float $latMax,
        public float $lngMin,
        public float $lngMax,
    ) {
    }

    public static function of(float $latMin, float $latMax, float $lngMin, float $lngMax): self
    {
        return new self(
            latMin: $latMin,
            latMax: $latMax,
            lngMin: $lngMin,
            lngMax: $lngMax,
        );
    }
}
