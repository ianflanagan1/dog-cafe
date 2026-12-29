<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Framework\Media\MediaUrl;
use App\Framework\Session\Auth;
use App\Framework\Session\FormTokens;
use App\Framework\Session\VisitorSession;
use App\Framework\View\ViewRenderer;
use App\Http\Controllers\AccountManagementController;
use App\Http\Controllers\FavouriteController;
use App\Http\Controllers\ListController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\SuggestController;
use App\Http\Controllers\TownController;
use App\Http\Controllers\VenueController;
use App\Http\ErrorResponses;
use App\Http\Website;
use App\Login\LoginAttempts;
use App\Login\ProviderAccount;
use App\MapPoints\MapCacheFileManager;
use App\MapPoints\MapPointsService;
use App\Services\AppUserDeletionService;
use App\Services\AppUserPictureService;
use App\Services\ListVenuePageService;
use App\Services\LoginService;
use App\Services\TownGeoService;
use App\Services\TownResolver;
use App\Services\TownSearchService;
use App\Towns\TownCookie;
use App\Towns\TownDirectory;
use App\Views\DogCafeSite;
use IanFlanagan\PhpClock\FakeClock;
use IanFlanagan\PhpFiles\LocalFiles;
use IanFlanagan\PhpHttpServer\CookieTransport;
use IanFlanagan\PhpHttpServer\WebRequest;
use IanFlanagan\PhpHttpServer\WebResponse;
use IanFlanagan\PhpLog\FakeLog;
use IanFlanagan\PhpRandomness\SystemRandomness;
use League\Flysystem\Filesystem;
use League\Flysystem\Local\LocalFilesystemAdapter;
use Tests\Fixtures\StoredVenue;
use Tests\Fixtures\TownBuilder;

/**
 * The whole site, with fakes for what is outside it, and one browser that visits it. It has the towns London, which has
 * venues 1 and 2, and Bath, which has none.
 */
final readonly class VisitedSite
{
    public const string LOGIN_CODE = 'a-good-code';

    private const int LONDON = 3719;

    private const string MANIFEST_PATH = __DIR__ . '/../Fixtures/View/site-manifest.json';

    private function __construct(
        private Browser $browser,
        private FakeAppUsers $fakeAppUsers,
        public FakeFavourites $fakeFavourites,
        public FakeSuggestions $fakeSuggestions,
        private FakeCachedTexts $fakeCachedTexts,
    ) {
    }

    public static function open(): self
    {
        return new self(
            browser: Browser::withoutCookies(),
            fakeAppUsers: new FakeAppUsers(),
            fakeFavourites: new FakeFavourites(),
            fakeSuggestions: new FakeSuggestions(),
            fakeCachedTexts: new FakeCachedTexts([]),
        );
    }

    /**
     * The same site, visited by a browser that has never been to it.
     */
    public function fromAnotherBrowser(): self
    {
        return clone($this, ['browser' => Browser::withoutCookies()]);
    }

    /**
     * The response to a request that the browser sends.
     */
    public function answer(WebRequest $webRequest): WebResponse
    {
        $visitorSession = $this->browser->request();
        $webResponse = $this->website($visitorSession)->answer($webRequest);
        $this->browser->receive($visitorSession);

        return $webResponse;
    }

    /**
     * Logs the browser in as a new user, whose ID it gives.
     *
     * @return int<1, max>
     */
    public function logIn(): int
    {
        $id = $this->fakeAppUsers->add(
            email: 'someone@example.com',
            name: null,
            picture: null,
        );
        $visitorSession = $this->browser->request();
        new Auth($visitorSession)->login(id: $id, picture: null);
        $this->browser->receive($visitorSession);

        return $id;
    }

    /**
     * The ID of the user that the browser is logged in as. Null when it isn't.
     */
    public function userId(): ?int
    {
        return new Auth($this->browser->request())->id();
    }

    /**
     * What a form on one of the browser's pages holds.
     */
    public function formToken(): string
    {
        return new FormTokens($this->browser->request())->forPage();
    }

    private function website(VisitorSession $visitorSession): Website
    {
        $auth = new Auth($visitorSession);
        $formTokens = new FormTokens($visitorSession);
        $fakeLog = new FakeLog();
        $fakeClock = new FakeClock(Instants::utc('2026-01-09 14:30:00'));
        $localFiles = new LocalFiles();
        $fakeVenues = new FakeVenues([
            StoredVenue::numbered(1)->withTown(self::LONDON),
            StoredVenue::numbered(2)->withTown(self::LONDON),
        ]);
        $viewRenderer = new ViewRenderer(
            auth: $auth,
            mediaUrl: new MediaUrl('/media'),
            site: new DogCafeSite(),
            localFiles: $localFiles,
            assetManifestPath: self::MANIFEST_PATH,
        );
        $errorResponses = new ErrorResponses($viewRenderer);
        $townDirectory = new TownDirectory(
            towns: new FakeTowns([
                TownBuilder::named(self::LONDON, 'London')->build(),
                TownBuilder::named(id: 2, name: 'Bath')->build(),
            ]),
            cachedTexts: $this->fakeCachedTexts,
        );
        $townResolver = new TownResolver(
            townGeoService: new TownGeoService($townDirectory),
            townDirectory: $townDirectory,
            ipLocations: new FakeIpLocations([]),
            log: $fakeLog,
        );
        $townCookie = new TownCookie(CookieTransport::HttpsOnly);
        $appUserPictureService = new AppUserPictureService(
            appUsers: $this->fakeAppUsers,
            filesystemOperator: new Filesystem(new LocalFilesystemAdapter(location: __DIR__ . '/no-pictures', lazyRootCreation: true)),
            pictureDownloads: new FakePictureDownloads([]),
            log: $fakeLog,
        );

        /**
         * @var array<int<0, 22>, array{
         *      latClusterLimit: float,
         *      lngClusterLimit: float,
         *      latChunkSize: float,
         *      lngChunkSize: float,
         *      chunkDecimals: int<1, max>,
         * }>
         */
        $zoomLevelProperties = require __DIR__ . '/../../config/mapZoomLevelProperties.php';

        return new Website(
            accountManagementController: new AccountManagementController(
                viewRenderer: $viewRenderer,
                errorResponses: $errorResponses,
                auth: $auth,
                formTokens: $formTokens,
                appUserDeletionService: new AppUserDeletionService(
                    auth: $auth,
                    appUsers: $this->fakeAppUsers,
                    appUserPictureService: $appUserPictureService,
                    log: $fakeLog,
                ),
            ),
            favouriteController: new FavouriteController(
                viewRenderer: $viewRenderer,
                errorResponses: $errorResponses,
                auth: $auth,
                venues: $fakeVenues,
                favourites: $this->fakeFavourites,
                clock: $fakeClock,
            ),
            listController: new ListController(
                viewRenderer: $viewRenderer,
                errorResponses: $errorResponses,
                townResolver: $townResolver,
                townCookie: $townCookie,
                townDirectory: $townDirectory,
                listVenuePageService: new ListVenuePageService(
                    cachedTexts: $this->fakeCachedTexts,
                    venues: $fakeVenues,
                    clock: $fakeClock,
                ),
            ),
            loginController: new LoginController(
                viewRenderer: $viewRenderer,
                errorResponses: $errorResponses,
                loginService: new LoginService(
                    config: ['googleClientId' => 'google-client', 'discordClientId' => 'discord-client'],
                    appUsers: $this->fakeAppUsers,
                    appUserPictureService: $appUserPictureService,
                    auth: $auth,
                    google: new FakeLoginProvider(
                        code: self::LOGIN_CODE,
                        redirectUrl: 'https://example.com/redirect-google-login',
                        answer: ProviderAccount::fromGoogleUser(['email' => 'me@example.com', 'verified_email' => true]),
                    ),
                    discord: new FakeLoginProvider(
                        code: self::LOGIN_CODE,
                        redirectUrl: 'https://example.com/redirect-discord-login',
                        answer: ProviderAccount::fromDiscordUser(['id' => '1', 'email' => 'me@example.com', 'verified' => true]),
                    ),
                    appUrl: 'https://example.com',
                    log: $fakeLog,
                ),
                loginAttempts: new LoginAttempts(
                    visitorSession: $visitorSession,
                    randomness: new SystemRandomness(),
                    clock: $fakeClock,
                    log: $fakeLog,
                ),
            ),
            mapController: new MapController(
                viewRenderer: $viewRenderer,
                errorResponses: $errorResponses,
                townResolver: $townResolver,
                townCookie: $townCookie,
                mapPointsService: new MapPointsService(
                    config: ['app_env' => 'local'],
                    zoomLevelProperties: $zoomLevelProperties,
                    venues: $fakeVenues,
                    clock: $fakeClock,
                    mapCacheFileManager: new MapCacheFileManager($localFiles, __DIR__ . '/no-cache'),
                ),
            ),
            suggestController: new SuggestController(
                viewRenderer: $viewRenderer,
                formTokens: $formTokens,
                suggestions: $this->fakeSuggestions,
                auth: $auth,
            ),
            townController: new TownController($errorResponses, new TownSearchService($townDirectory)),
            venueController: new VenueController(
                viewRenderer: $viewRenderer,
                errorResponses: $errorResponses,
                auth: $auth,
                venues: $fakeVenues,
                favourites: $this->fakeFavourites,
                clock: $fakeClock,
            ),
            errorResponses: $errorResponses,
        );
    }
}
