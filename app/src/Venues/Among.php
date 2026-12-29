<?php

declare(strict_types=1);

namespace App\Venues;

/**
 * The venues with these IDs, those that have closed for good among them.
 */
final readonly class Among implements VenueArea
{
    /**
     * @param list<int<1, max>> $ids
     */
    private function __construct(
        public array $ids,
    ) {
    }

    /**
     * @param list<int<1, max>> $ids
     */
    public static function of(
        array $ids,
    ): self {
        return new self($ids);
    }
}
