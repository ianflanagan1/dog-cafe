<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Controllers;

use IanFlanagan\PhpHttpMessages\HttpMethod;
use IanFlanagan\PhpHttpServer\WebResponse;
use Override;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\VisitedSite;
use Tests\Fixtures\Headers;
use Tests\Fixtures\Requests;
use Tests\Fixtures\StoredVenue;

final class FavouriteControllerTest extends TestCase
{
    private VisitedSite $visitedSite;

    #[Override]
    protected function setUp(): void
    {
        $this->visitedSite = VisitedSite::open();
    }

    public function test_a_venue_that_is_saved_is_listed_until_it_is_removed(): void
    {
        $this->assertGreaterThan(0, $this->visitedSite->logIn());

        $this->assertSame(201, $this->save(StoredVenue::numbered(2)->extId())->status);
        $this->assertStringContainsString('"name":"The Dog 2"', $this->listed());
        $this->assertStringNotContainsString('"name":"The Dog 1"', $this->listed());
        $this->assertStringContainsString(
            'The Dog 2',
            $this->visitedSite->answer(Requests::get(target: '/favs', headers: []))->body,
        );

        $this->assertSame(204, $this->remove(StoredVenue::numbered(2)->extId())->status);
        $this->assertStringContainsString('"items":[]', $this->listed());
    }

    public function test_removing_a_venue_that_is_not_saved_changes_nothing(): void
    {
        $id = $this->visitedSite->logIn();

        $this->assertSame(204, $this->remove(StoredVenue::numbered(2)->extId())->status);
        $this->assertSame([], $this->visitedSite->fakeFavourites->venueIdsOf($id)->items);
    }

    public function test_a_venue_that_does_not_exist_cannot_be_saved_or_removed(): void
    {
        $this->assertGreaterThan(0, $this->visitedSite->logIn());

        $this->assertSame(404, $this->save(StoredVenue::numbered(3)->extId())->status);
        $this->assertSame(404, $this->remove(StoredVenue::numbered(3)->extId())->status);
        $this->assertSame(404, $this->remove('not-an-id')->status);
    }

    public function test_an_id_that_no_venue_can_have_is_refused(): void
    {
        $this->assertGreaterThan(0, $this->visitedSite->logIn());

        $this->assertSame(422, $this->save('')->status);
        $this->assertSame(422, $this->save('not-an-id')->status);
    }

    public function test_a_page_of_favourites_after_the_last_is_not_found(): void
    {
        $this->assertGreaterThan(0, $this->visitedSite->logIn());

        $this->assertSame(
            404,
            $this->visitedSite->answer(Requests::get(target: '/favs?page=2', headers: []))->status,
        );
    }

    public function test_a_visitor_logs_in_and_returns_to_the_exact_address(): void
    {
        $webResponse = $this->visitedSite->answer(Requests::get(target: '/favs?page=2&open_now=', headers: []));

        $this->assertSame(302, $webResponse->status);
        $this->assertSame(
            '/login?location=%2Ffavs%3Fpage%3D2%26open_now%3D',
            Headers::first($webResponse, 'location'),
        );
    }

    public function test_a_visitor_has_no_favourites_in_the_api(): void
    {
        $this->assertSame(
            401,
            $this->visitedSite->answer(Requests::get(target: '/api/v1/search-favs', headers: []))->status,
        );
        $this->assertSame(401, $this->save(StoredVenue::numbered(2)->extId())->status);
        $this->assertSame(401, $this->remove(StoredVenue::numbered(2)->extId())->status);
    }

    private function save(string $extId): WebResponse
    {
        return $this->visitedSite->answer(Requests::form(
            httpMethod: HttpMethod::Post,
            target: '/api/v1/favs',
            fields: ['ext_id' => $extId],
        ));
    }

    private function remove(string $extId): WebResponse
    {
        return $this->visitedSite->answer(Requests::of(
            httpMethod: HttpMethod::Delete,
            target: '/api/v1/favs/' . $extId,
            headers: [],
            body: '',
        ));
    }

    private function listed(): string
    {
        return $this->visitedSite->answer(Requests::get(target: '/api/v1/search-favs?timestamp=1', headers: []))->body;
    }
}
