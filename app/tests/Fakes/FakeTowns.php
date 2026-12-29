<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Towns\Town;
use App\Towns\Towns;
use Override;

/**
 * The towns it is given, which counts how often they are asked for.
 */
final class FakeTowns implements Towns
{
    public private(set) int $reads = 0;

    /**
     * @param list<Town> $towns
     */
    public function __construct(private readonly array $towns)
    {
    }

    #[Override]
    public function withVenues(): array
    {
        ++$this->reads;
        $towns = array_filter($this->towns, static fn (Town $town): bool => $town->venueCount > 0);
        usort(
            array: $towns,
            callback: static fn (Town $a, Town $b): int => $b->venueCount <=> $a->venueCount,
        );

        return $towns;
    }
}
