<?php

declare(strict_types=1);

namespace App\Services;

use App\Framework\Support\Geo;
use App\Towns\Town;
use App\Towns\TownDirectory;
use LogicException;

/**
 * Service for geospatial operations related to towns.
 */
final readonly class TownGeoService
{
    public function __construct(private TownDirectory $townDirectory)
    {
    }

    public function getClosestTown(float $lat, float $lng): Town
    {
        // TODO: Would be more efficient to divide towns in regions instead of comparing to all towns individually

        $towns = $this->townDirectory->getAll();
        $minDistance = INF;
        $closest = $towns->first() ?? throw new LogicException('There is no town');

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
