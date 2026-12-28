<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Framework\Database\Database;
use App\Framework\Support\StandardTypes;
use RuntimeException;

/**
 * @phpstan-import-type PosInt from StandardTypes
 *
 * @phpstan-type FavouritesArray list<PosInt>
 */
final readonly class FavouriteRepository
{
    public function __construct(
        private Database $database,
    ) {
    }

    /**
     * @param PosInt $appUserId
     * @param PosInt $venueId
     * @param non-empty-string $venueExtId
     */
    public function save(int $appUserId, int $venueId, string $venueExtId): void
    {
        $rows = $this->database->action(
            'INSERT INTO favourite (app_user_id, venue_id, venue_ext_id, created_at)
            VALUES (?, ?, ?, NOW())',
            [
                $appUserId,
                $venueId,
                $venueExtId,
            ],
        );

        if ($rows === 0) {
            throw new RuntimeException('The favourite was not saved');
        }
    }

    /**
     * @param PosInt $appUserId
     * @param PosInt $venueId
     */
    public function delete(int $appUserId, int $venueId): bool
    {
        $rows = $this->database->action(
            'UPDATE favourite SET active = false
            WHERE active = true AND app_user_id = ? AND venue_id = ?',
            [
                $appUserId,
                $venueId,
            ]
        );

        return $rows > 0;
    }

    /**
     * @param PosInt $appUserId
     * @return FavouritesArray
     */
    public function fetchForUser(int $appUserId): array
    {
        /** @var FavouritesArray */

        $res =  $this->database->fetchAllColumn(
            'SELECT venue_id FROM favourite WHERE app_user_id = ?',
            [$appUserId]
        );

        return $res;
    }
}
