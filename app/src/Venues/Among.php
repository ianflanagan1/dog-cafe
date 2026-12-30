<?php

declare(strict_types=1);

namespace App\Venues;

use IanFlanagan\PhpValueCollections\ImmutableList;

/**
 * The venues with these IDs, those that have closed for good among them.
 */
final readonly class Among implements VenueArea
{
    /**
     * @param ImmutableList<int<1, max>> $ids
     */
    private function __construct(
        public ImmutableList $ids,
    ) {
    }

    /**
     * @param ImmutableList<int<1, max>> $ids
     */
    public static function of(
        ImmutableList $ids,
    ): self {
        return new self($ids);
    }
}
