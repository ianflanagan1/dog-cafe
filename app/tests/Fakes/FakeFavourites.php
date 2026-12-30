<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Favourites\Favourites;
use IanFlanagan\PhpValueCollections\ImmutableList;
use Override;

/**
 * Favourites held in memory.
 */
final class FakeFavourites implements Favourites
{
    /** @var array<int<1, max>, ImmutableList<int<1, max>>> Venues' IDs by user's ID */
    private array $venueIds = [];

    #[Override]
    public function add(int $appUserId, int $venueId, string $venueExtId): void
    {
        $this->venueIds[$appUserId] = $this->venueIdsOf($appUserId)->with($venueId);
    }

    #[Override]
    public function remove(int $appUserId, int $venueId): void
    {
        $this->venueIds[$appUserId] = $this->venueIdsOf($appUserId)->filter(
            static fn (int $id): bool => $id !== $venueId,
        );
    }

    #[Override]
    public function venueIdsOf(int $appUserId): ImmutableList
    {
        return $this->venueIds[$appUserId] ?? ImmutableList::empty();
    }
}
