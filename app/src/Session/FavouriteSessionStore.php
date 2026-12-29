<?php

declare(strict_types=1);

namespace App\Session;

use App\Favourites\Favourites;
use App\Framework\Session\Auth;
use App\Framework\Session\SessionInterface;
use App\Framework\Support\StandardTypes;

/**
 * @phpstan-import-type PosInt from StandardTypes
 */
final readonly class FavouriteSessionStore
{
    private const string SESSION_KEY = 'appUserFavourites';

    public function __construct(
        private SessionInterface $session,
        private Favourites $favourites,
        private Auth $auth,
    ) {
    }

    /**
     * @return list<PosInt>
     */
    public function getAll(): array
    {
        $appUserId = $this->auth->id();

        if ($appUserId === null) {
            return [];
        }

        return self::parse($this->session->get(self::SESSION_KEY)) ?? $this->load($appUserId);
    }

    /**
     * @param PosInt $venueId
     * @param non-empty-string $extId
     */
    public function add(int $venueId, string $extId): bool
    {
        $appUserId = $this->auth->id();

        if ($appUserId === null) {
            return false;
        }

        $this->favourites->add(
            appUserId: $appUserId,
            venueId: $venueId,
            venueExtId: $extId,
        );

        $favourites = $this->getAll();
        $favourites[] = $venueId;
        $this->session->put(self::SESSION_KEY, $favourites);

        return true;
    }

    /**
     * @param PosInt $venueId
     */
    public function delete(int $venueId): void
    {
        $appUserId = $this->auth->id();

        // A venue that isn't a favourite needs no change
        if ($appUserId === null || !$this->favourites->remove($appUserId, $venueId)) {
            return;
        }

        $this->session->put(
            key: self::SESSION_KEY,
            value: array_diff($this->getAll(), [$venueId]),
        );
    }

    /**
     * @param PosInt $appUserId
     */
    public function refresh(int $appUserId): void
    {
        $this->session->put(self::SESSION_KEY, $this->favourites->venueIdsOf($appUserId));
    }

    /**
     * The venue IDs a session holds, or null when what it holds is no list of them.
     *
     * @return ?list<PosInt>
     */
    private static function parse(mixed $stored): ?array
    {
        if (!is_array($stored)) {
            return null;
        }

        $ids = array_values(array_filter($stored, static fn (mixed $id): bool => is_int($id) && $id > 0));

        return count($ids) === count($stored)
            ? $ids
            : null;
    }

    /**
     * @param PosInt $appUserId
     * @return list<PosInt>
     */
    private function load(int $appUserId): array
    {
        $favourites = $this->favourites->venueIdsOf($appUserId);
        $this->session->put(self::SESSION_KEY, $favourites);

        return $favourites;
    }
}
