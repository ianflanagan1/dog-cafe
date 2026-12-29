<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Controllers;

use App\Framework\Database\GenericRepository;
use App\Framework\Http\HttpMethod;
use App\Framework\Http\Request;
use App\Framework\Http\Response;
use App\Framework\Media\MediaUrl;
use App\Framework\Session\Auth;
use App\Framework\Session\FormTokenHandler;
use App\Framework\Session\SessionListManager;
use App\Framework\View\ViewRenderer;
use App\Http\Controllers\LoginController;
use App\Http\FormRequests\LoginRedirectRequest;
use App\Http\FormRequests\LoginRequest;
use App\Login\LoginProviderError;
use App\Repositories\AppUserRepository;
use App\Repositories\FavouriteRepository;
use App\Services\AppUserPictureService;
use App\Services\LoginService;
use App\Session\FavouriteSessionStore;
use App\Views\DogCafeSite;
use Closure;
use IanFlanagan\PhpFiles\LocalFiles;
use IanFlanagan\PhpLog\FakeLog;
use IanFlanagan\PhpRandomness\SystemRandomness;
use IanFlanagan\PhpResultType\Failure;
use Iterator;
use League\Flysystem\FilesystemOperator;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\ArraySession;
use Tests\Fakes\FakeLoginProvider;
use Tests\Fakes\FakePictureDownloads;
use Tests\Fakes\UnconnectedDatabase;

/**
 * No login succeeds here, as that needs the database, so the tests ask LoginService where one would return to.
 */
final class LoginControllerTest extends TestCase
{
    private const string MANIFEST_PATH = __DIR__ . '/../../../Fixtures/View/manifest.json';

    private const string OAUTH_STATE_KEY = 'oauthState';

    private const string SESSION_KEY_PRE_LOGIN_LOCATION = 'loginLocation';

    private ArraySession $arraySession;

    private FormTokenHandler $formTokenHandler;

    private LoginService $loginService;

    private ViewRenderer $viewRenderer;

    #[Override]
    protected function setUp(): void
    {
        $this->arraySession = new ArraySession();
        $this->formTokenHandler = new FormTokenHandler(
            sessionListManager: new SessionListManager($this->arraySession),
            randomness: new SystemRandomness(),
        );

        $database = UnconnectedDatabase::create();
        $appUserRepository = new AppUserRepository($database, new GenericRepository($database));
        $auth = new Auth($this->arraySession);
        $noLogin = new FakeLoginProvider(
            code: 'unused',
            redirectUrl: 'unused',
            answer: Failure::of(LoginProviderError::NoAnswer),
        );

        $this->viewRenderer = new ViewRenderer(
            auth: $auth,
            mediaUrl: new MediaUrl('/media'),
            site: new DogCafeSite(),
            localFiles: new LocalFiles(),
            assetManifestPath: self::MANIFEST_PATH,
        );
        $this->loginService = new LoginService(
            config: [
                'googleClientId'        => 'google-client',
                'discordClientId'       => 'discord-client',
            ],
            appUserRepository: $appUserRepository,
            session: $this->arraySession,
            favouriteSessionStore: new FavouriteSessionStore(
                session: $this->arraySession,
                favouriteRepository: new FavouriteRepository($database),
                auth: $auth,
            ),
            appUserPictureService: new AppUserPictureService(
                appUserRepository: $appUserRepository,
                filesystemOperator: self::createStub(FilesystemOperator::class),
                pictureDownloads: new FakePictureDownloads([]),
                log: new FakeLog(),
            ),
            auth: $auth,
            google: $noLogin,
            discord: $noLogin,
            appUrl: 'https://example.com',
            log: new FakeLog(),
        );
    }

    /**
     * @return Iterator<non-empty-string, array{Closure(LoginRedirectRequest, ViewRenderer, LoginService, FormTokenHandler): Response}>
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

    /**
     * @return Iterator<non-empty-string, array{mixed}>
     */
    public static function unusableSessionValues(): Iterator
    {
        yield 'another site' => ['https://evil.example'];
        yield 'another site, without a scheme' => ['//evil.example'];
        yield 'a script' => ['javascript:alert(1)'];
    }

    #[DataProvider('pagesOnThisSite')]
    public function test_a_login_returns_to_the_exact_page_it_was_started_from(string $address): void
    {
        $this->visitLogin('location=' . urlencode($address));

        $this->assertALoginReturnsTo($address);
    }

    #[DataProvider('queriesWithoutALocation')]
    public function test_a_login_without_a_location_returns_home(string $queryString): void
    {
        $this->visitLogin($queryString);

        $this->assertALoginReturnsTo('/');
    }

    #[DataProvider('queriesWithoutALocation')]
    #[DataProvider('queriesWithAnAddressElsewhere')]
    public function test_a_login_without_a_usable_location_forgets_the_one_stored_earlier(string $queryString): void
    {
        $this->visitLogin('location=%2Fvenue%2Fdog-duck');
        $this->visitLogin($queryString);

        $this->assertALoginReturnsTo('/');
    }

    #[DataProvider('queriesWithAnAddressElsewhere')]
    public function test_a_login_never_leaves_this_site(string $queryString): void
    {
        $this->visitLogin($queryString);

        $this->assertALoginReturnsTo('/');
    }

    #[DataProvider('unusableSessionValues')]
    public function test_an_unusable_location_already_in_the_session_returns_home(mixed $stored): void
    {
        $this->arraySession->put(self::SESSION_KEY_PRE_LOGIN_LOCATION, $stored);

        $this->assertALoginReturnsTo('/');
    }

    /**
     * @param Closure(LoginRedirectRequest, ViewRenderer, LoginService, FormTokenHandler): Response $callback
     */
    #[DataProvider('callbacks')]
    public function test_a_failed_login_goes_back_to_the_login_page_which_says_why_once(Closure $callback): void
    {
        $response = $this->comeBack($callback, ['code' => 'a-code']);

        $this->assertSame(303, $response->status);
        $this->assertSame(['location' => '/login?location=%2F'], $response->headers);
        $this->assertStringContainsString('Try again in a few minutes', $this->loginPage('')->body);
        $this->assertStringNotContainsString('role="alert"', $this->loginPage('')->body);
    }

    /**
     * @param Closure(LoginRedirectRequest, ViewRenderer, LoginService, FormTokenHandler): Response $callback
     */
    #[DataProvider('callbacks')]
    public function test_a_cancelled_login_is_said_to_be_unfinished(Closure $callback): void
    {
        $response = $this->comeBack($callback, ['error' => 'access_denied']);

        $this->assertSame(['location' => '/login?location=%2F'], $response->headers);
        $this->assertStringContainsString('sign-in wasn’t finished', $this->loginPage('')->body);
    }

    /**
     * @param Closure(LoginRedirectRequest, ViewRenderer, LoginService, FormTokenHandler): Response $callback
     */
    #[DataProvider('callbacks')]
    public function test_a_login_after_a_failed_one_still_returns_to_the_page_it_was_started_from(Closure $callback): void
    {
        $this->visitLogin('location=%2Flist%2FBath%3Fpage%3D2%26open_now%3D');

        $response = $this->comeBack(callback: $callback, query: []);

        $this->assertSame(['location' => '/login?location=%2Flist%2FBath%3Fpage%3D2%26open_now%3D'], $response->headers);

        $this->visitLogin('location=%2Flist%2FBath%3Fpage%3D2%26open_now%3D');

        $this->assertALoginReturnsTo('/list/Bath?page=2&open_now=');
    }

    public function test_an_unusable_failure_in_the_session_is_not_shown(): void
    {
        $this->arraySession->put('loginFailure', 'no-such-failure');

        $this->assertStringNotContainsString('role="alert"', $this->loginPage('')->body);
    }

    /**
     * Requests /login with the query string decoded as PHP decodes one into $_GET.
     */
    private function loginPage(string $queryString): Response
    {
        parse_str($queryString, $query);

        return new LoginController()->login(
            loginRequest: new LoginRequest(new Request(
                method: HttpMethod::GET,
                target: '/login?' . $queryString,
                query: array_filter(
                    array: $query,
                    callback: is_string(...),
                    mode: ARRAY_FILTER_USE_KEY,
                ),
                parsedBody: [],
                headers: [],
                serverParams: [],
            )),
            viewRenderer: $this->viewRenderer,
            loginService: $this->loginService,
            formTokenHandler: $this->formTokenHandler,
        );
    }

    private function visitLogin(string $queryString): void
    {
        $this->assertSame(200, $this->loginPage($queryString)->status);
    }

    private function assertALoginReturnsTo(string $address): void
    {
        $this->assertSame($address, $this->loginService->getPreLoginLocation()->address);
    }

    /**
     * The response to a provider that sends someone back with the query.
     *
     * @param Closure(LoginRedirectRequest, ViewRenderer, LoginService, FormTokenHandler): Response $callback
     * @param array<string, string> $query
     */
    private function comeBack(Closure $callback, array $query): Response
    {
        return $callback(
            new LoginRedirectRequest(new Request(
                method: HttpMethod::GET,
                target: '/',
                query: ['state' => $this->formTokenHandler->createToken(self::OAUTH_STATE_KEY), ...$query],
                parsedBody: [],
                headers: [],
                serverParams: [],
            )),
            $this->viewRenderer,
            $this->loginService,
            $this->formTokenHandler,
        );
    }
}
