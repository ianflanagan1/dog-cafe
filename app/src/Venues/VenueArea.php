<?php

declare(strict_types=1);

namespace App\Venues;

use IanFlanagan\PhpResultType\Value;

/**
 * Which venues a search is among, before its filters.
 *
 * @phpstan-sealed InTown|Among|InRectangle
 */
interface VenueArea extends Value
{
}
