<?php

declare(strict_types=1);

namespace App\Venues;

use App\MapPoints\MapBounds;

/**
 * The venues between two latitudes and two longitudes.
 */
final readonly class InRectangle implements VenueArea
{
    private function __construct(
        public MapBounds $mapBounds,
    ) {
    }

    public static function of(
        MapBounds $mapBounds,
    ): self {
        return new self($mapBounds);
    }
}
