<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Controllers;

use App\Framework\Database\GenericRepository;
use App\Framework\Http\HttpMethod;
use App\Framework\Http\Request;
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
 * The callbacks are called without a code, so the login fails before it needs Google, Discord or the database. A login that
 * succeeds is sent to the same place.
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
        $this->formTokenHandler = new FormTokenHandler(new SessionListManager($this->arraySession));

        $database = UnconnectedDatabase::create();
        $appUserRepository = new AppUserRepository($database, new GenericRepository($database));
        $auth = new Auth($this->arraySession);
        $noLogin = new FakeLoginProvider('unused', 'unused', Failure::of(LoginProviderError::NoAnswer));

        $this->viewRenderer = new ViewRenderer(
            auth: $auth,
            mediaUrl: new MediaUrl('/media'),
            site: new DogCafeSite(),
            assetManifestPath: self::MANIFEST_PATH,
        );
        $this->loginService = new LoginService(
            config: [
                'googleClientId'        => 'google-client',
                'discordClientId'       => 'discord-client',
            ],
            appUserRepository: $appUserRepository,
            session: $this->arraySession,
            favouriteSessionStore: new FavouriteSessionStore($this->arraySession, new FavouriteRepository($database), $auth),
            appUserPictureService: new AppUserPictureService(
                appUserRepository: $appUserRepository,
                filesystemOperator: self::createStub(FilesystemOperator::class),
                pictureDownloads: new FakePictureDownloads([]),
            ),
            auth: $auth,
            google: $noLogin,
            discord: $noLogin,
            appUrl: 'https://example.com',
        );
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

        $this->assertBothCallbacksRedirectTo($address);
    }

    #[DataProvider('queriesWithoutALocation')]
    public function test_a_login_without_a_location_returns_home(string $queryString): void
    {
        $this->visitLogin($queryString);

        $this->assertBothCallbacksRedirectTo('/');
    }

    #[DataProvider('queriesWithoutALocation')]
    #[DataProvider('queriesWithAnAddressElsewhere')]
    public function test_a_login_without_a_usable_location_keeps_the_one_stored_earlier(string $queryString): void
    {
        $this->visitLogin('location=%2Fvenue%2Fdog-duck');
        $this->visitLogin($queryString);

        $this->assertBothCallbacksRedirectTo('/venue/dog-duck');
    }

    #[DataProvider('queriesWithAnAddressElsewhere')]
    public function test_a_login_never_leaves_this_site(string $queryString): void
    {
        $this->visitLogin($queryString);

        $this->assertBothCallbacksRedirectTo('/');
    }

    #[DataProvider('unusableSessionValues')]
    public function test_an_unusable_location_already_in_the_session_returns_home(mixed $stored): void
    {
        $this->arraySession->put(self::SESSION_KEY_PRE_LOGIN_LOCATION, $stored);

        $this->assertBothCallbacksRedirectTo('/');
    }

    /**
     * Requests /login with the query string decoded as PHP decodes one into $_GET.
     */
    private function visitLogin(string $queryString): void
    {
        parse_str($queryString, $query);

        $response = new LoginController()->login(
            loginRequest: new LoginRequest(new Request(
                method: HttpMethod::GET,
                target: '/login?' . $queryString,
                query: array_filter($query, is_string(...), ARRAY_FILTER_USE_KEY),
                parsedBody: [],
                headers: [],
                serverParams: [],
            )),
            viewRenderer: $this->viewRenderer,
            loginService: $this->loginService,
            formTokenHandler: $this->formTokenHandler,
        );

        $this->assertSame(200, $response->status);
    }

    private function assertBothCallbacksRedirectTo(string $address): void
    {
        $loginController = new LoginController();

        foreach ([$loginController->redirectGoogleLogin(...), $loginController->redirectDiscordLogin(...)] as $callback) {
            $query = ['state' => $this->formTokenHandler->createToken(self::OAUTH_STATE_KEY)];

            $response = $callback(
                new LoginRedirectRequest(new Request(
                    method: HttpMethod::GET,
                    target: '/',
                    query: $query,
                    parsedBody: [],
                    headers: [],
                    serverParams: [],
                )),
                $this->viewRenderer,
                $this->loginService,
                $this->formTokenHandler,
            );

            $this->assertSame(303, $response->status);
            $this->assertSame(['location' => $address], $response->headers);
        }
    }
}
