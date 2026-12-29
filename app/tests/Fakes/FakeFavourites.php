<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Favourites\Favourites;
use Override;

/**
 * Favourites held in memory.
 */
final class FakeFavourites implements Favourites
{
    /** @var array<int<1, max>, list<int<1, max>>> Venues' IDs by user's ID */
    private array $venueIds = [];

    #[Override]
    public function add(int $appUserId, int $venueId, string $venueExtId): void
    {
        $this->venueIds[$appUserId][] = $venueId;
    }

    #[Override]
    public function remove(int $appUserId, int $venueId): bool
    {
        $before = $this->venueIdsOf($appUserId);
        $this->venueIds[$appUserId] = array_values(array_diff($before, [$venueId]));

        return $this->venueIds[$appUserId] !== $before;
    }

    #[Override]
    public function venueIdsOf(int $appUserId): array
    {
        return $this->venueIds[$appUserId] ?? [];
    }
}
