<?php

declare(strict_types=1);

namespace App\Venues;

use App\Enums\VenueType;
use App\OpeningHours\OpenState;

/**
 * A venue as the frontend's lists and its map read it.
 */
final readonly class ListedVenueJson
{
    private function __construct()
    {
    }

    /**
     * @return array<non-empty-string, string|bool|list<int>|null>
     */
    public static function encode(ListedVenue $listedVenue): array
    {
        $venueSummary = $listedVenue->venueSummary;

        return [
            'ext_id'      => $venueSummary->extId,
            'name'        => $venueSummary->name,
            'image'       => is_string($venueSummary->image) ? $venueSummary->image : null,
            'types'       => $venueSummary->types->map(static fn (VenueType $venueType): int => $venueType->value)->items,
            'open'        => $listedVenue->availability->openState === OpenState::Open,
            'change_time' => $listedVenue->availability->changeTime,
        ];
    }
}
