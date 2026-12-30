<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use IanFlanagan\PhpHttpMessages\HttpMethod;
use Iterator;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\VisitedSite;
use Tests\Fixtures\Headers;
use Tests\Fixtures\Requests;
use Tests\Fixtures\StoredVenue;

final class WebsiteTest extends TestCase
{
    private VisitedSite $visitedSite;

    #[Override]
    protected function setUp(): void
    {
        $this->visitedSite = VisitedSite::open();
    }

    /**
     * @return Iterator<non-empty-string, array{non-empty-string, non-empty-string}>
     */
    public static function pages(): Iterator
    {
        yield 'the home page' => ['/', 'London'];
        yield 'the list' => ['/list', 'London'];
        yield 'the list, with a last slash' => ['/list/', 'London'];
        yield "a town's list" => ['/list/Bath', 'Bath'];
        yield "a town's list, whatever its case" => ['/list/bATH?types=cafe&open_now=', 'Bath'];
        yield 'the map' => ['/map', 'id="map"'];
        yield "a town's map" => ['/map/Bath?open_now=', 'id="map"'];
        yield 'a venue by its address' => ['/venue/The-Dog-1', 'The Dog 1'];
        yield 'a venue by its ID' => ['/venue/' . StoredVenue::numbered(2)->extId(), 'The Dog 2'];
        yield 'the login page' => ['/login', 'redirect-google-login'];
        yield 'the suggestion page' => ['/suggest', 'name="suggest"'];
    }

    /**
     * @return Iterator<non-empty-string, array{non-empty-string, non-empty-string}>
     */
    public static function answers(): Iterator
    {
        yield "a town's venues" => ['/api/v1/search-list/London?timestamp=5', '"name":"The Dog 1"'];
        yield 'the time a list was asked for' => ['/api/v1/search-list/London?timestamp=5', '"totalPages":1,"timestamp":5'];
        yield 'a list asked for at no time' => ['/api/v1/search-list/London', '"timestamp":null'];
        yield 'towns' => ['/api/v1/search-town?search=ba', '"results":[["Bath","Bath"'];
        yield 'one venue' => ['/api/v1/venue-short?ext_id=' . StoredVenue::numbered(1)->extId(), '"venue":{'];
        yield 'the venues on the map' => ['/api/v1/search-map?lat1=51&lat2=52&lng1=-1&lng2=0&zoom=16&timestamp=5', '{"data":{"points":[[1,51.5,-0.1391598,"0000000000000000000001"],[1,51.5,-0.1391598,"0000000000000000000002"]],"timestamp":5}}'];
    }

    /**
     * @return Iterator<non-empty-string, array{HttpMethod, non-empty-string}>
     */
    public static function unknownRequests(): Iterator
    {
        yield 'a path that is not there' => [HttpMethod::Get, '/nowhere'];
        yield 'one below a page' => [HttpMethod::Get, '/list/Bath/cafes'];
        yield 'a town that is not there' => [HttpMethod::Get, '/list/Nowhere'];
        yield 'a map of a town that is not there' => [HttpMethod::Get, '/map/Nowhere'];
        yield 'a page after the last' => [HttpMethod::Get, '/list/London?page=2'];
        yield 'a venue that is not there' => [HttpMethod::Get, '/venue/The-Dog-9'];
        yield 'no venue' => [HttpMethod::Get, '/venue'];
        yield 'a venue that can not be' => [HttpMethod::Get, '/venue/caf%C3%A9'];
        yield 'an API list of no town' => [HttpMethod::Get, '/api/v1/search-list/'];
        yield 'an API list of a town that is not there' => [HttpMethod::Get, '/api/v1/search-list/Nowhere'];
        yield 'an ID of no venue' => [HttpMethod::Get, '/api/v1/venue-short?ext_id=' . StoredVenue::numbered(9)->extId()];
        yield 'a method that a page has not' => [HttpMethod::Post, '/list'];
        yield 'a page for a form' => [HttpMethod::Get, '/logout'];
    }

    /**
     * @return Iterator<non-empty-string, array{non-empty-string, non-empty-string}>
     */
    public static function invalidQueries(): Iterator
    {
        yield 'a search for no town' => ['/api/v1/search-town', '`search` is required'];
        yield 'an empty search' => ['/api/v1/search-town?search=', '`search` is required'];
        yield 'an ID that no venue can have' => ['/api/v1/venue-short?ext_id=1', 'Value given for `ext_id` is not valid'];
        yield 'a map of nowhere' => ['/api/v1/search-map?lat1=51&lat2=52&lng1=-1&zoom=16', '`lng2` is required'];
    }

    #[DataProvider('pages')]
    public function test_a_page_is_shown(string $target, string $text): void
    {
        $webResponse = $this->visitedSite->answer(Requests::get(target: $target, headers: []));

        $this->assertSame(200, $webResponse->status);
        $this->assertStringContainsString($text, $webResponse->body);
    }

    #[DataProvider('answers')]
    public function test_the_api_answers(string $target, string $text): void
    {
        $webResponse = $this->visitedSite->answer(Requests::get($target, ['accept' => 'application/json']));

        $this->assertSame(200, $webResponse->status);
        $this->assertStringContainsString($text, $webResponse->body);
    }

    #[DataProvider('unknownRequests')]
    public function test_what_does_not_exist_is_not_found(HttpMethod $httpMethod, string $target): void
    {
        $page = $this->visitedSite->answer(Requests::of(
            httpMethod: $httpMethod,
            target: $target,
            headers: [],
            body: '',
        ));
        $this->assertSame(404, $page->status);
        $this->assertStringContainsString('<title>404</title>', $page->body);

        $json = $this->visitedSite->answer(Requests::of(
            httpMethod: $httpMethod,
            target: $target,
            headers: ['accept' => 'application/json'],
            body: '',
        ));
        $this->assertSame(404, $json->status);
        $this->assertSame('{"data":{"errors":[{"code":5,"message":"Item not found"}]}}', $json->body);
    }

    #[DataProvider('invalidQueries')]
    public function test_a_query_that_makes_no_sense_is_refused_with_the_reason(string $target, string $message): void
    {
        $webResponse = $this->visitedSite->answer(Requests::get($target, ['accept' => 'application/json']));

        $this->assertSame(422, $webResponse->status);
        $this->assertStringContainsString($message, $webResponse->body);
        $this->assertSame(
            422,
            $this->visitedSite->answer(Requests::get(target: $target, headers: []))->status,
        );
    }

    public function test_a_request_for_a_pages_headers_alone_is_answered_as_one_for_the_page(): void
    {
        $this->assertSame(
            200,
            $this->visitedSite->answer(Requests::of(
                httpMethod: HttpMethod::Head,
                target: '/list/Bath',
                headers: [],
                body: '',
            ))->status,
        );
    }

    public function test_the_town_of_a_list_or_a_map_is_the_one_shown_next_time(): void
    {
        $this->assertStringStartsWith(
            'town=2; ',
            Headers::first(
                webResponse: $this->visitedSite->answer(Requests::get(target: '/list/Bath', headers: [])),
                name: 'set-cookie',
            ) ?? '',
        );
        $this->assertStringStartsWith(
            'town=2; ',
            Headers::first(
                webResponse: $this->visitedSite->answer(Requests::get(target: '/map/Bath', headers: [])),
                name: 'set-cookie',
            ) ?? '',
        );

        $webResponse = $this->visitedSite->answer(Requests::get('/list', ['cookie' => 'town=2']));
        $this->assertStringContainsString('Bath', $webResponse->body);
        $this->assertNull(Headers::first($webResponse, 'set-cookie'));
    }

    public function test_the_docs_are_a_permanent_redirect_to_their_external_page(): void
    {
        $webResponse = $this->visitedSite->answer(Requests::get(target: '/docs', headers: []));

        $this->assertSame(301, $webResponse->status);
        $this->assertSame(
            'https://guiltless-pheasant-a99.notion.site/URLS-5bb81775fcbd4fbdac1910142f785f9f',
            Headers::first($webResponse, 'location'),
        );
    }
}
