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

        $res = $this->session->get(self::SESSION_KEY);

        assert(
            $res === null || is_array($res),
            'Favourites must be null or array'
        );

        /** @phpstan-var ?FavouritesArray $res */

        return $res ?? $this->load($appUserId);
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

        $this->favouriteRepository->save($appUserId, $venueId, $extId);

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
            self::SESSION_KEY,
            array_diff($this->getAll(), [$venueId])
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
