<?php

declare(strict_types=1);

namespace App\Favourites;

use App\Framework\Support\StandardTypes;

/**
 * The venues each user has saved.
 *
 * @phpstan-import-type PosInt from StandardTypes
 */
interface Favourites
{
    /**
     * @param PosInt $appUserId
     * @param PosInt $venueId
     * @param non-empty-string $venueExtId
     */
    public function add(int $appUserId, int $venueId, string $venueExtId): void;

    /**
     * @param PosInt $appUserId
     * @param PosInt $venueId
     * @return bool Whether it was one of the user's favourites
     */
    public function remove(int $appUserId, int $venueId): bool;

    /**
     * The IDs of the venues the user has saved, in the order they saved them.
     *
     * @param PosInt $appUserId
     * @return list<PosInt>
     */
    public function venueIdsOf(int $appUserId): array;
}
