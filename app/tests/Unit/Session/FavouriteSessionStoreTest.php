<?php

declare(strict_types=1);

namespace Tests\Unit\Session;

use App\Framework\Session\Auth;
use App\Session\FavouriteSessionStore;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\ArraySession;
use Tests\Fakes\FakeFavourites;

final class FavouriteSessionStoreTest extends TestCase
{
    public function test_favourites_are_read_from_the_session(): void
    {
        $this->assertSame(
            [4, 5],
            $this->favouritesWithSessionValue([4, 5]),
        );
    }

    public function test_favourites_are_read_from_the_database_when_the_session_holds_no_list_of_them(): void
    {
        $this->assertSame(
            [1, 2],
            $this->favouritesWithSessionValue(null),
        );
        $this->assertSame(
            [1, 2],
            $this->favouritesWithSessionValue('4,5'),
        );
        $this->assertSame(
            [1, 2],
            $this->favouritesWithSessionValue([4, '5']),
        );
    }

    /**
     * @return list<int>
     */
    private function favouritesWithSessionValue(mixed $stored): array
    {
        $fakeFavourites = new FakeFavourites();
        $fakeFavourites->add(
            appUserId: 7,
            venueId: 1,
            venueExtId: 'one',
        );
        $fakeFavourites->add(
            appUserId: 7,
            venueId: 2,
            venueExtId: 'two',
        );

        $session = new ArraySession();
        $auth = new Auth($session);
        $auth->login(id: 7, picture: null);
        $session->put('appUserFavourites', $stored);

        return new FavouriteSessionStore(
            session: $session,
            favourites: $fakeFavourites,
            auth: $auth,
        )->getAll();
    }
}
