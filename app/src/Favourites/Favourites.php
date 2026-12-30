<?php

declare(strict_types=1);

namespace App\Favourites;

use App\Framework\Support\StandardTypes;
use IanFlanagan\PhpValueCollections\ImmutableList;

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
     * One that isn't a favourite stays that way.
     *
     * @param PosInt $appUserId
     * @param PosInt $venueId
     */
    public function remove(int $appUserId, int $venueId): void;

    /**
     * The IDs of the venues the user has saved, in the order they saved them.
     *
     * @param PosInt $appUserId
     * @return ImmutableList<PosInt>
     */
    public function venueIdsOf(int $appUserId): ImmutableList;
}
