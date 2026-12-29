<?php

declare(strict_types=1);

namespace App\MapPoints;

use App\Framework\Support\StandardTypes;
use Override;

/**
 * Several venues too close together to show apart. Clicking it zooms the map to its bounds.
 *
 * @phpstan-import-type PosInt from StandardTypes
 */
final readonly class ClusterPoint implements MapPoint
{
    /**
     * @param PosInt $count
     */
    private function __construct(
        #[Override]
        public float $lat,
        #[Override]
        public float $lng,
        public int $count,
        public MapBounds $mapBounds,
    ) {
    }

    /**
     * @param PosInt $count
     */
    public static function of(float $lat, float $lng, int $count, MapBounds $mapBounds): self
    {
        return new self(
            lat: $lat,
            lng: $lng,
            count: $count,
            mapBounds: $mapBounds,
        );
    }
}
