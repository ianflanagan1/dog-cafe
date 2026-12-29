<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Controllers;

use App\Framework\Errors\NotFoundException;
use App\Framework\Http\HttpMethod;
use App\Framework\Http\Request;
use App\Framework\Http\Response;
use App\Framework\Session\Auth;
use App\Http\Controllers\FavouriteController;
use App\Http\FormRequests\FavRequest;
use App\Http\FormRequests\ListRequest;
use IanFlanagan\PhpClock\FakeClock;
use Override;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\Browser;
use Tests\Fakes\FakeFavourites;
use Tests\Fakes\FakeVenues;
use Tests\Fakes\Instants;
use Tests\Fixtures\StoredVenue;

final class FavouriteControllerTest extends TestCase
{
    private const int USER = 7;

    private Auth $auth;

    private FakeFavourites $fakeFavourites;

    private FakeVenues $fakeVenues;

    #[Override]
    protected function setUp(): void
    {
        $this->auth = new Auth(Browser::withoutCookies()->request());
        $this->auth->login(id: self::USER, picture: null);
        $this->fakeFavourites = new FakeFavourites();
        $this->fakeVenues = new FakeVenues([StoredVenue::numbered(1), StoredVenue::numbered(2)]);
    }

    public function test_a_venue_that_is_saved_is_listed_until_it_is_removed(): void
    {
        $this->assertSame(201, $this->save(StoredVenue::numbered(2)->extId())->status);
        $this->assertStringContainsString('"name":"The Dog 2"', $this->listed());
        $this->assertStringNotContainsString('"name":"The Dog 1"', $this->listed());

        $this->assertSame(204, $this->remove(StoredVenue::numbered(2)->extId())->status);
        $this->assertStringContainsString('"items":[]', $this->listed());
    }

    public function test_removing_a_venue_that_is_not_saved_changes_nothing(): void
    {
        $this->assertSame(204, $this->remove(StoredVenue::numbered(2)->extId())->status);
        $this->assertSame([], $this->fakeFavourites->venueIdsOf(self::USER));
    }

    public function test_a_venue_that_does_not_exist_cannot_be_saved(): void
    {
        $this->expectException(NotFoundException::class);

        self::fail('It gave ' . get_debug_type($this->save(StoredVenue::numbered(3)->extId())));
    }

    private function save(string $extId): Response
    {
        return new FavouriteController()->favAdd(
            favRequest: new FavRequest(new Request(
                method: HttpMethod::POST,
                target: '/api/v1/favs',
                query: [],
                parsedBody: ['ext_id' => $extId],
                headers: [],
                serverParams: [],
            )),
            auth: $this->auth,
            favourites: $this->fakeFavourites,
            venues: $this->fakeVenues,
        );
    }

    private function remove(string $extId): Response
    {
        return new FavouriteController()->favDel(
            auth: $this->auth,
            favourites: $this->fakeFavourites,
            venues: $this->fakeVenues,
            extId: $extId,
        );
    }

    private function listed(): string
    {
        return new FavouriteController()->fansJson(
            listRequest: new ListRequest(new Request(
                method: HttpMethod::GET,
                target: '/api/v1/search-favs',
                query: ['timestamp' => '1'],
                parsedBody: [],
                headers: [],
                serverParams: [],
            )),
            auth: $this->auth,
            venues: $this->fakeVenues,
            favourites: $this->fakeFavourites,
            clock: new FakeClock(Instants::utc('2026-01-09 14:30:00')),
        )->body;
    }
}
