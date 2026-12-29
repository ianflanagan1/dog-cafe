<?php

declare(strict_types=1);

namespace App\Venues;

/**
 * The venues of one town.
 */
final readonly class InTown implements VenueArea
{
    /**
     * @param int<1, max> $townId
     */
    private function __construct(
        public int $townId,
    ) {
    }

    /**
     * @param int<1, max> $townId
     */
    public static function of(
        int $townId,
    ): self {
        return new self($townId);
    }
}
