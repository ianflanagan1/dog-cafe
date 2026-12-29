<?php

declare(strict_types=1);

namespace App\Session;

use App\Framework\Session\Auth;
use App\Framework\Session\SessionInterface;
use App\Framework\Support\StandardTypes;
use App\Repositories\FavouriteRepository;

/**
 * @phpstan-import-type PosInt from StandardTypes
 * @phpstan-import-type FavouritesArray from FavouriteRepository
 */
final readonly class FavouriteSessionStore
{
    private const string SESSION_KEY = 'appUserFavourites';

    public function __construct(
        private SessionInterface $session,
        private FavouriteRepository $favouriteRepository,
        private Auth $auth,
    ) {
    }

    /**
     * @return FavouritesArray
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

        $this->favouriteRepository->save(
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
        if ($appUserId === null || !$this->favouriteRepository->delete($appUserId, $venueId)) {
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
        $this->session->put(self::SESSION_KEY, $this->favouriteRepository->fetchForUser($appUserId));
    }

    /**
     * The venue IDs a session holds, or null when what it holds is no list of them.
     *
     * @return ?FavouritesArray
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
     * @return FavouritesArray
     */
    private function load(int $appUserId): array
    {
        $favourites = $this->favouriteRepository->fetchForUser($appUserId);
        $this->session->put(self::SESSION_KEY, $favourites);

        return $favourites;
    }
}
