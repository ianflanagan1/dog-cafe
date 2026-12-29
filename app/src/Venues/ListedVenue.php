<?php

declare(strict_types=1);

namespace App\Venues;

use App\OpeningHours\Availability;
use App\OpeningHours\LocalTime;
use IanFlanagan\PhpResultType\Value;

/**
 * A venue in a list, with whether it is open now.
 */
final readonly class ListedVenue implements Value
{
    private function __construct(
        public VenueSummary $venueSummary,
        public Availability $availability,
    ) {
    }

    public static function at(VenueSummary $venueSummary, LocalTime $localTime): self
    {
        return new self(
            venueSummary: $venueSummary,
            availability: Availability::at($venueSummary->openingHours, $localTime),
        );
    }
}
