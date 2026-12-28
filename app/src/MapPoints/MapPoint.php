<?php

declare(strict_types=1);

namespace App\MapPoints;

/**
 * What the map shows in one place.
 *
 * @phpstan-sealed SinglePoint|ClusterPoint
 */
interface MapPoint
{
    public float $lat { get; }

    public float $lng { get; }
}
