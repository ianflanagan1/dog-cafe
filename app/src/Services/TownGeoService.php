<?php

declare(strict_types=1);

namespace App\Services;

use App\Framework\Support\Geo;
use App\Towns\Town;
use App\Towns\TownDirectory;

/**
 * Service for geospatial operations related to towns.
 */
final readonly class TownGeoService
{
    public function __construct(private TownDirectory $townDirectory)
    {
    }

    /**
     * The town closest to the place, the one with the most venues if several are as close. Null when there are no towns.
     */
    public function getClosestTown(float $lat, float $lng): ?Town
    {
        // TODO: Would be more efficient to divide towns in regions instead of comparing to all towns individually

        $towns = $this->townDirectory->getAll();
        $minDistance = INF;
        $closest = null;

        $kmPerLng = Geo::getKmPerLng($lat);

        foreach ($towns->items as $item) {
            $dist = Geo::getDistanceForOrdinalRanking(
                mainLat: $lat,
                mainLng: $lng,
                secondaryLat: $item->lat,
                secondaryLng: $item->lng,
                kmPerLng: $kmPerLng,
            );
            if ($dist < $minDistance) {
                $minDistance = $dist;
                $closest = $item;
            }
        }

        return $closest;
    }
}
