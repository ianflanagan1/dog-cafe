<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Controllers;

use IanFlanagan\PhpHttpServer\WebResponse;
use Iterator;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\VisitedSite;
use Tests\Fixtures\Headers;
use Tests\Fixtures\Requests;

final class LoginControllerTest extends TestCase
{
    private VisitedSite $visitedSite;

    #[Override]
    protected function setUp(): void
    {
        $this->visitedSite = VisitedSite::open();
    }

    /**
     * @return Iterator<non-empty-string, array{non-empty-string}>
     */
    public static function callbacks(): Iterator
    {
        yield 'Google' => ['/redirect-google-login'];
        yield 'Discord' => ['/redirect-discord-login'];
    }

    /**
     * @return Iterator<non-empty-string, array{non-empty-string}>
     */
    public static function pagesOnThisSite(): Iterator
    {
        yield 'a plain path' => ['/venue/dog-duck'];
        yield 'a path with a query string' => ['/list/Bath?page=2&types[0]=cafe&open_now='];
        yield 'a path with an escaped character and a plus sign' => ['/venue/caf%C3%A9+bar'];
        yield 'a path with an address in its query string' => ['/list/Bath?from=https://dog.example'];
    }

    /**
     * @return Iterator<non-empty-string, array{string}>
     */
    public static function queriesWithoutALocation(): Iterator
    {
        yield 'no location' => [''];
        yield 'an empty location' => ['location='];
    }

    /**
     * @return Iterator<non-empty-string, array{string}>
     */
    public static function queriesWithAnAddressElsewhere(): Iterator
    {
        yield 'another site' => ['location=https://evil.example'];
        yield 'another site, encoded' => ['location=https%3A%2F%2Fevil.example'];
        yield 'another site, doubly encoded' => ['location=https%253A%252F%252Fevil.example'];
        yield 'another site, without a scheme' => ['location=//evil.example'];
        yield 'another site, without a scheme, encoded' => ['location=%2F%2Fevil.example'];
        yield 'another site, without a scheme, doubly encoded' => ['location=%252F%252Fevil.example'];
        yield 'another site, with a backslash' => ['location=/\evil.example'];
        yield 'another site, hidden by a tab' => ['location=/%09/evil.example'];
        yield 'a script' => ['location=javascript:alert(1)'];
        yield 'a path with a line break' => ['location=/venue%0D%0ASet-Cookie:a=b'];
        yield 'a list of locations' => ['location[]=/venue/dog-duck'];
    }

    #[DataProvider('pagesOnThisSite')]
    public function test_a_login_returns_to_the_exact_page_it_was_started_from(string $address): void
    {
        $this->assertALoginReturnsTo($address, 'location=' . urlencode($address));
    }

    #[DataProvider('queriesWithoutALocation')]
    #[DataProvider('queriesWithAnAddressElsewhere')]
    public function test_a_login_without_a_usable_location_returns_home_and_never_leaves_this_site(string $queryString): void
    {
        $this->assertALoginReturnsTo('/', $queryString);
    }

    #[DataProvider('callbacks')]
    public function test_a_login_logs_the_visitor_in_with_a_new_session(string $callback): void
    {
        $webResponse = $this->comeBack(
            callback: $callback,
            query: ['state' => $this->beginLogin(''), 'code' => VisitedSite::LOGIN_CODE],
        );

        $this->assertSame(
            '/',
            Headers::first($webResponse, 'location'),
        );
        $this->assertSame(1, $this->visitedSite->userId());
    }

    #[DataProvider('callbacks')]
    public function test_an_answer_to_a_login_the_visitor_did_not_begin_is_refused(string $callback): void
    {
        $state = $this->beginLogin('');

        $this->assertSame(
            403,
            $this->comeBack(
                callback: $callback,
                query: ['state' => 'another', 'code' => VisitedSite::LOGIN_CODE],
            )->status,
        );
        $this->assertSame(
            403,
            $this->comeBack($callback, ['code' => VisitedSite::LOGIN_CODE])->status,
        );
        $this->visitedSite = $this->visitedSite->fromAnotherBrowser();
        $this->assertSame(
            403,
            $this->comeBack(
                callback: $callback,
                query: ['state' => $state, 'code' => VisitedSite::LOGIN_CODE],
            )->status,
        );
        $this->assertNull($this->visitedSite->userId());
    }

    #[DataProvider('callbacks')]
    public function test_a_failed_login_goes_back_to_the_login_page_which_says_why_once(string $callback): void
    {
        $webResponse = $this->comeBack(
            callback: $callback,
            query: ['state' => $this->beginLogin(''), 'code' => 'a-bad-code'],
        );

        $this->assertSame(303, $webResponse->status);
        $this->assertSame(
            '/login?location=%2F',
            Headers::first($webResponse, 'location'),
        );
        $this->assertStringContainsString('Try again in a few minutes', $this->loginPage(''));
        $this->assertStringNotContainsString('role="alert"', $this->loginPage(''));
    }

    #[DataProvider('callbacks')]
    public function test_a_cancelled_login_is_said_to_be_unfinished_and_still_returns_to_its_page(string $callback): void
    {
        $state = $this->beginLogin('location=%2Flist%2FBath%3Fpage%3D2%26open_now%3D');
        $webResponse = $this->comeBack(
            callback: $callback,
            query: ['state' => $state, 'error' => 'access_denied'],
        );

        $this->assertSame(
            '/login?location=%2Flist%2FBath%3Fpage%3D2%26open_now%3D',
            Headers::first($webResponse, 'location'),
        );
        $this->assertStringContainsString('sign-in wasn’t finished', $this->loginPage(''));
    }

    private function assertALoginReturnsTo(string $address, string $queryString): void
    {
        $webResponse = $this->comeBack(
            callback: '/redirect-google-login',
            query: ['state' => $this->beginLogin($queryString), 'code' => VisitedSite::LOGIN_CODE],
        );

        $this->assertSame(303, $webResponse->status);
        $this->assertSame(
            $address,
            Headers::first($webResponse, 'location'),
        );
    }

    /**
     * Opens the login page. The state in its links to the providers, which is the same in both.
     */
    private function beginLogin(string $queryString): string
    {
        $this->assertSame(
            2,
            preg_match_all(
                pattern: '/state=([0-9a-f]{64})/',
                subject: $this->loginPage($queryString),
                matches: $matches,
                flags: PREG_PATTERN_ORDER,
            ),
        );
        $state = $matches[1][0] ?? '';
        $this->assertSame(
            [$state, $state],
            $matches[1],
        );

        return $state;
    }

    private function loginPage(string $queryString): string
    {
        return $this->visitedSite->answer(Requests::get(target: '/login?' . $queryString, headers: []))->body;
    }

    /**
     * The response to a provider that sends someone back with the query.
     *
     * @param array<string, string> $query
     */
    private function comeBack(string $callback, array $query): WebResponse
    {
        return $this->visitedSite->answer(Requests::get(
            target: $callback . '?' . http_build_query($query),
            headers: [],
        ));
    }
}
