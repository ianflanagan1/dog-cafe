<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Towns\Town;
use App\Towns\Towns;
use IanFlanagan\PhpValueCollections\ImmutableList;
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
    public function withVenues(): ImmutableList
    {
        ++$this->reads;

        return ImmutableList::fromArray($this->towns)
            ->filter(static fn (Town $town): bool => $town->venueCount > 0)
            ->sortByDescending(static fn (Town $town): int => $town->venueCount);
    }
}
