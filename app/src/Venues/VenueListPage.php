<?php

declare(strict_types=1);

namespace App\Venues;

use IanFlanagan\PhpResultType\Value;
use IanFlanagan\PhpValueCollections\ImmutableList;

/**
 * One page of a list of venues, and how many pages the list has.
 */
final readonly class VenueListPage implements Value
{
    /**
     * @param int<0, max> $totalPages
     * @param ImmutableList<ListedVenue> $venues
     */
    private function __construct(
        public int $totalPages,
        public ImmutableList $venues,
    ) {
    }

    /**
     * @param int<0, max> $totalPages
     * @param ImmutableList<ListedVenue> $venues
     */
    public static function of(int $totalPages, ImmutableList $venues): self
    {
        return new self($totalPages, $venues);
    }
}
