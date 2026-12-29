<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Controllers;

use App\Framework\Http\HttpMethod;
use App\Framework\Http\Request;
use App\Framework\Http\Response;
use App\Framework\Media\MediaUrl;
use App\Framework\Session\Auth;
use App\Framework\Session\VisitorSession;
use App\Framework\View\ViewRenderer;
use App\Http\Controllers\LoginController;
use App\Http\FormRequests\LoginRedirectRequest;
use App\Http\FormRequests\LoginRequest;
use App\Login\LoginAttempts;
use App\Login\ProviderAccount;
use App\Services\AppUserPictureService;
use App\Services\LoginService;
use App\Views\DogCafeSite;
use Closure;
use IanFlanagan\PhpClock\FakeClock;
use IanFlanagan\PhpFiles\LocalFiles;
use IanFlanagan\PhpLog\FakeLog;
use IanFlanagan\PhpRandomness\SystemRandomness;
use Iterator;
use League\Flysystem\FilesystemOperator;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\Browser;
use Tests\Fakes\FakeAppUsers;
use Tests\Fakes\FakeLoginProvider;
use Tests\Fakes\FakePictureDownloads;
use Tests\Fakes\Instants;

final class LoginControllerTest extends TestCase
{
    private const string MANIFEST_PATH = __DIR__ . '/../../../Fixtures/View/manifest.json';

    private const string CODE = 'a-good-code';

    private Browser $browser;

    #[Override]
    protected function setUp(): void
    {
        $this->browser = Browser::withoutCookies();
    }

    /**
     * @return Iterator<non-empty-string, array{Closure(LoginRedirectRequest, ViewRenderer, LoginService, LoginAttempts): Response}>
     */
    public static function callbacks(): Iterator
    {
        yield 'Google' => [new LoginController()->redirectGoogleLogin(...)];
        yield 'Discord' => [new LoginController()->redirectDiscordLogin(...)];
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

    /**
     * @param Closure(LoginRedirectRequest, ViewRenderer, LoginService, LoginAttempts): Response $callback
     */
    #[DataProvider('callbacks')]
    public function test_a_login_logs_the_visitor_in_with_a_new_session(Closure $callback): void
    {
        $response = $this->comeBack(
            callback: $callback,
            query: ['state' => $this->stateOf($this->loginPage('')), 'code' => self::CODE],
        );

        $this->assertSame(['location' => '/'], $response->headers);
        $this->assertSame(1, new Auth($this->browser->request())->id());
    }

    /**
     * @param Closure(LoginRedirectRequest, ViewRenderer, LoginService, LoginAttempts): Response $callback
     */
    #[DataProvider('callbacks')]
    public function test_an_answer_to_a_login_the_visitor_did_not_begin_is_refused(Closure $callback): void
    {
        $state = $this->stateOf($this->loginPage(''));

        $this->assertSame(
            403,
            $this->comeBack(
                callback: $callback,
                query: ['state' => 'another', 'code' => self::CODE],
            )->status,
        );
        $this->assertSame(
            403,
            $this->comeBack($callback, ['code' => self::CODE])->status,
        );
        $this->browser = Browser::withoutCookies();
        $this->assertSame(
            403,
            $this->comeBack(
                callback: $callback,
                query: ['state' => $state, 'code' => self::CODE],
            )->status,
        );
        $this->assertNull(new Auth($this->browser->request())->id());
    }

    /**
     * @param Closure(LoginRedirectRequest, ViewRenderer, LoginService, LoginAttempts): Response $callback
     */
    #[DataProvider('callbacks')]
    public function test_a_failed_login_goes_back_to_the_login_page_which_says_why_once(Closure $callback): void
    {
        $response = $this->comeBack(
            callback: $callback,
            query: ['state' => $this->stateOf($this->loginPage('')), 'code' => 'a-bad-code'],
        );

        $this->assertSame(303, $response->status);
        $this->assertSame(['location' => '/login?location=%2F'], $response->headers);
        $this->assertStringContainsString('Try again in a few minutes', $this->loginPage('')->body);
        $this->assertStringNotContainsString('role="alert"', $this->loginPage('')->body);
    }

    /**
     * @param Closure(LoginRedirectRequest, ViewRenderer, LoginService, LoginAttempts): Response $callback
     */
    #[DataProvider('callbacks')]
    public function test_a_cancelled_login_is_said_to_be_unfinished_and_still_returns_to_its_page(Closure $callback): void
    {
        $state = $this->stateOf($this->loginPage('location=%2Flist%2FBath%3Fpage%3D2%26open_now%3D'));
        $response = $this->comeBack(
            callback: $callback,
            query: ['state' => $state, 'error' => 'access_denied'],
        );

        $this->assertSame(['location' => '/login?location=%2Flist%2FBath%3Fpage%3D2%26open_now%3D'], $response->headers);
        $this->assertStringContainsString('sign-in wasn’t finished', $this->loginPage('')->body);
    }

    /**
     * @param non-empty-string $target
     * @param array<string, mixed> $query
     */
    private static function request(string $target, array $query): Request
    {
        return new Request(
            method: HttpMethod::GET,
            target: $target,
            query: $query,
            parsedBody: [],
            headers: [],
            serverParams: [],
        );
    }

    private static function viewRenderer(VisitorSession $visitorSession): ViewRenderer
    {
        return new ViewRenderer(
            auth: new Auth($visitorSession),
            mediaUrl: new MediaUrl('/media'),
            site: new DogCafeSite(),
            localFiles: new LocalFiles(),
            assetManifestPath: self::MANIFEST_PATH,
        );
    }

    private static function loginAttempts(VisitorSession $visitorSession): LoginAttempts
    {
        return new LoginAttempts(
            visitorSession: $visitorSession,
            randomness: new SystemRandomness(),
            clock: new FakeClock(Instants::utc('2026-01-09 14:30:00')),
            log: new FakeLog(),
        );
    }

    private static function loginService(VisitorSession $visitorSession): LoginService
    {
        $fakeAppUsers = new FakeAppUsers();

        return new LoginService(
            config: [
                'googleClientId'        => 'google-client',
                'discordClientId'       => 'discord-client',
            ],
            appUsers: $fakeAppUsers,
            appUserPictureService: new AppUserPictureService(
                appUsers: $fakeAppUsers,
                filesystemOperator: self::createStub(FilesystemOperator::class),
                pictureDownloads: new FakePictureDownloads([]),
                log: new FakeLog(),
            ),
            auth: new Auth($visitorSession),
            google: new FakeLoginProvider(
                code: self::CODE,
                redirectUrl: 'https://example.com/redirect-google-login',
                answer: ProviderAccount::fromGoogleUser(['email' => 'me@example.com', 'verified_email' => true]),
            ),
            discord: new FakeLoginProvider(
                code: self::CODE,
                redirectUrl: 'https://example.com/redirect-discord-login',
                answer: ProviderAccount::fromDiscordUser(['id' => '1', 'email' => 'me@example.com', 'verified' => true]),
            ),
            appUrl: 'https://example.com',
            log: new FakeLog(),
        );
    }

    private function assertALoginReturnsTo(string $address, string $queryString): void
    {
        $response = $this->comeBack(
            callback: new LoginController()->redirectGoogleLogin(...),
            query: ['state' => $this->stateOf($this->loginPage($queryString)), 'code' => self::CODE],
        );

        $this->assertSame(303, $response->status);
        $this->assertSame(['location' => $address], $response->headers);
    }

    /**
     * The state in the login page's links to the providers, which is the same in both.
     */
    private function stateOf(Response $response): string
    {
        $this->assertSame(200, $response->status);
        $this->assertSame(
            2,
            preg_match_all(
                pattern: '/state=([0-9a-f]{64})/',
                subject: $response->body,
                matches: $matches,
                flags: PREG_PATTERN_ORDER,
            ),
        );
        $this->assertSame($matches[1][0], $matches[1][1]);

        return $matches[1][0];
    }

    /**
     * Requests /login with the query string decoded as PHP decodes one into $_GET.
     */
    private function loginPage(string $queryString): Response
    {
        parse_str($queryString, $query);
        $visitorSession = $this->browser->request();
        $response = new LoginController()->login(
            loginRequest: new LoginRequest(self::request(
                target: '/login?' . $queryString,
                query: array_filter(
                    array: $query,
                    callback: is_string(...),
                    mode: ARRAY_FILTER_USE_KEY,
                ),
            )),
            viewRenderer: self::viewRenderer($visitorSession),
            loginService: self::loginService($visitorSession),
            loginAttempts: self::loginAttempts($visitorSession),
        );
        $this->browser->receive($visitorSession);

        return $response;
    }

    /**
     * The response to a provider that sends someone back with the query.
     *
     * @param Closure(LoginRedirectRequest, ViewRenderer, LoginService, LoginAttempts): Response $callback
     * @param array<string, string> $query
     */
    private function comeBack(Closure $callback, array $query): Response
    {
        $visitorSession = $this->browser->request();
        $response = $callback(
            new LoginRedirectRequest(self::request('/', $query)),
            self::viewRenderer($visitorSession),
            self::loginService($visitorSession),
            self::loginAttempts($visitorSession),
        );
        $this->browser->receive($visitorSession);

        return $response;
    }
}
