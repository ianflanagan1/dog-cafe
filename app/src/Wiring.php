<?php

declare(strict_types=1);

namespace App;

use App\CachedTexts\RedisCachedTexts;
use App\Favourites\SqlFavourites;
use App\Framework\Media\MediaUrl;
use App\Framework\Session\Auth;
use App\Framework\Session\FormTokens;
use App\Framework\Session\VisitorSession;
use App\Framework\Session\VisitorSessions;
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
use App\IpLocation\IpApiLocations;
use App\JsonApi\JsonApi;
use App\Login\AccessTokens;
use App\Login\DiscordLogin;
use App\Login\GoogleLogin;
use App\Login\LoginAttempts;
use App\MapPoints\MapCacheFileManager;
use App\MapPoints\MapPointsService;
use App\MapPoints\ZoomedOutPoints;
use App\Pictures\HttpPictureDownloads;
use App\Services\AppUserDeletionService;
use App\Services\AppUserPictureService;
use App\Services\ListVenuePageService;
use App\Services\LoginService;
use App\Services\TownGeoService;
use App\Services\TownResolver;
use App\Services\TownSearchService;
use App\Settings\LocalDisk;
use App\Settings\MediaStorage;
use App\Settings\PostgresServer;
use App\Settings\RedisServer;
use App\Settings\S3Bucket;
use App\Settings\Settings;
use App\Suggestions\SqlSuggestions;
use App\Towns\SqlTowns;
use App\Towns\TownCookie;
use App\Towns\TownDirectory;
use App\Users\SqlAppUsers;
use App\Venues\SqlVenues;
use App\Views\DogCafeSite;
use AsyncAws\S3\S3Client;
use IanFlanagan\PhpClock\SystemClock;
use IanFlanagan\PhpConsole\Console;
use IanFlanagan\PhpDatabase\ConnectionSettings as PostgresSettings;
use IanFlanagan\PhpDatabase\Encryption as PostgresEncryption;
use IanFlanagan\PhpDatabase\PostgresDatabase;
use IanFlanagan\PhpFiles\LocalFiles;
use IanFlanagan\PhpHttpClient\HttpClient;
use IanFlanagan\PhpHttpClient\HttpResponseLimit;
use IanFlanagan\PhpHttpClient\HttpTimeout;
use IanFlanagan\PhpHttpMessages\HttpHeader;
use IanFlanagan\PhpLog\ConsoleLog;
use IanFlanagan\PhpRandomness\SystemRandomness;
use IanFlanagan\PhpRedis\ConnectionSettings as RedisSettings;
use IanFlanagan\PhpRedis\Encryption as RedisEncryption;
use IanFlanagan\PhpRedis\RedisDatabase;
use IanFlanagan\PhpRedis\Timeout;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpSessions\RedisSessions;
use IanFlanagan\PhpSessions\SessionCookie;
use IanFlanagan\PhpSessions\SessionLifetimes;
use League\Flysystem\AsyncAwsS3\AsyncAwsS3Adapter;
use League\Flysystem\Filesystem;
use League\Flysystem\Local\LocalFilesystemAdapter;
use RuntimeException;

/**
 * Builds the app that public/index.php runs, with everything it uses. Nothing else builds an adapter.
 */
final readonly class Wiring
{
    // COUPLED:media-mount: wiring
    private const string MEDIA_DIRECTORY = __DIR__ . '/../storage/media';

    private const string MAP_CACHE_DIRECTORY = __DIR__ . '/../shared-backend/cache';

    // Written by the frontend build (frontend/vite.config.js); mounted in dev (compose.yaml), copied into the prod image (deploy/php/Dockerfile)
    // COUPLED:vite-manifest-path: wiring
    private const string ASSET_MANIFEST_PATH = '/static/build/.vite/manifest.json';

    private const string USER_AGENT = 'DogCafe/1.0';

    public function __construct(private Settings $settings)
    {
    }

    public function app(): App
    {
        $sessionLifetimes = self::sessionLifetimes();

        return new App(
            visitorSessions: new VisitorSessions(
                sessions: new RedisSessions(
                    redis: self::redisDatabase($this->settings->sessionServer),
                    keyPrefix: 'dog-cafe:session:',
                    lifetimes: $sessionLifetimes,
                ),
                sessionCookie: SessionCookie::of(
                    name: 'DOGCAFEID',
                    domain: $this->settings->sessionCookieDomain,
                    transport: $this->settings->cookieTransport,
                    lifetimes: $sessionLifetimes,
                ),
                clock: new SystemClock(),
                randomness: new SystemRandomness(),
            ),
            website: $this->website(...),
            errorResponses: fn (VisitorSession $visitorSession): ErrorResponses => new ErrorResponses($this->viewRenderer(new Auth(
                $visitorSession,
            ))),
            log: self::log(),
        );
    }

    private static function log(): ConsoleLog
    {
        return new ConsoleLog(new Console(), new SystemClock());
    }

    private static function sessionLifetimes(): SessionLifetimes
    {
        $result = SessionLifetimes::parse(365 * 86_400, 365 * 86_400);

        return $result instanceof Success
            ? $result->value
            : throw new RuntimeException("Sessions' lifetimes are not valid: {$result->error->name}");
    }

    private static function postgresDatabase(PostgresServer $postgresServer): PostgresDatabase
    {
        return PostgresDatabase::open(PostgresSettings::of(
            host: $postgresServer->host,
            port: $postgresServer->port,
            database: $postgresServer->database,
            user: $postgresServer->user,
            password: $postgresServer->password,
            encryption: PostgresEncryption::None, // The server is on a private network (README.md, Production)
        ));
    }

    private static function redisDatabase(RedisServer $redisServer): RedisDatabase
    {
        $result = Timeout::fromMilliseconds(2_500);

        return $result instanceof Success
            ? RedisDatabase::at(RedisSettings::of(
                host: $redisServer->host,
                port: $redisServer->port,
                password: $redisServer->password,
                encryption: RedisEncryption::None, // The server is on a private network (README.md, Production)
                connectTimeout: $result->value,
                readTimeout: $result->value,
            ))
            : throw new RuntimeException("Redis's timeout is not valid");
    }

    private static function mediaFiles(MediaStorage $mediaStorage): Filesystem
    {
        return new Filesystem(match (true) {
            $mediaStorage instanceof LocalDisk => new LocalFilesystemAdapter(self::MEDIA_DIRECTORY),
            $mediaStorage instanceof S3Bucket  => new AsyncAwsS3Adapter(
                // Credentials come from the environment: AWS_ACCESS_KEY_ID and AWS_SECRET_ACCESS_KEY, or the instance's role
                client: new S3Client([
                    ...$mediaStorage->region === '' ? [] : ['region' => $mediaStorage->region],
                    ...$mediaStorage->endpoint === '' ? [] : ['endpoint' => $mediaStorage->endpoint],
                ]),
                bucket: $mediaStorage->name,
            ),
        });
    }

    private static function jsonApi(int $timeoutMilliseconds): JsonApi
    {
        return new JsonApi(
            httpClient: new HttpClient(),
            httpTimeout: self::httpTimeout($timeoutMilliseconds),
            httpResponseLimit: self::httpResponseLimit(1_000_000),
            userAgent: self::userAgent(),
            log: self::log(),
        );
    }

    private static function pictureDownloads(): HttpPictureDownloads
    {
        return new HttpPictureDownloads(
            httpClient: new HttpClient(),
            httpTimeout: self::httpTimeout(30_000),
            httpResponseLimit: self::httpResponseLimit(5_000_000), // Held in memory, within php.ini's memory_limit
            userAgent: self::userAgent(),
            log: self::log(),
        );
    }

    private static function httpTimeout(int $milliseconds): HttpTimeout
    {
        $result = HttpTimeout::fromMilliseconds($milliseconds);

        return $result instanceof Success
            ? $result->value
            : throw new RuntimeException("{$milliseconds} ms is not a timeout");
    }

    private static function httpResponseLimit(int $bytes): HttpResponseLimit
    {
        $result = HttpResponseLimit::fromBytes($bytes);

        return $result instanceof Success
            ? $result->value
            : throw new RuntimeException("{$bytes} bytes is not a response limit");
    }

    private static function userAgent(): HttpHeader
    {
        $result = HttpHeader::parse('user-agent', self::USER_AGENT);

        return $result instanceof Success
            ? $result->value
            : throw new RuntimeException('The user agent is not valid');
    }

    /**
     * The site for one visitor. It connects to the database.
     */
    private function website(VisitorSession $visitorSession): Website
    {
        $clock = new SystemClock();
        $consoleLog = self::log();
        $auth = new Auth($visitorSession);
        $formTokens = new FormTokens($visitorSession);
        $viewRenderer = $this->viewRenderer($auth);
        $errorResponses = new ErrorResponses($viewRenderer);
        $townCookie = new TownCookie($this->settings->cookieTransport);
        $redisCachedTexts = new RedisCachedTexts(self::redisDatabase($this->settings->cacheServer));

        $postgresDatabase = self::postgresDatabase($this->settings->postgresServer);
        $sqlVenues = new SqlVenues($postgresDatabase);
        $sqlFavourites = new SqlFavourites($postgresDatabase);
        $sqlAppUsers = new SqlAppUsers($postgresDatabase);

        $townDirectory = new TownDirectory(new SqlTowns($postgresDatabase), $redisCachedTexts);
        $townResolver = new TownResolver(
            townGeoService: new TownGeoService($townDirectory),
            townDirectory: $townDirectory,
            ipLocations: new IpApiLocations(
                jsonApi: self::jsonApi(5_000), // A page waits for the answer
                apiUrl: 'http://ip-api.com/json/',
                log: $consoleLog,
            ),
            log: $consoleLog,
        );
        $appUserPictureService = new AppUserPictureService(
            appUsers: $sqlAppUsers,
            filesystemOperator: self::mediaFiles($this->settings->mediaStorage),
            pictureDownloads: self::pictureDownloads(),
            log: $consoleLog,
        );

        return new Website(
            accountManagementController: new AccountManagementController(
                viewRenderer: $viewRenderer,
                errorResponses: $errorResponses,
                auth: $auth,
                formTokens: $formTokens,
                appUserDeletionService: new AppUserDeletionService(
                    auth: $auth,
                    appUsers: $sqlAppUsers,
                    appUserPictureService: $appUserPictureService,
                    log: $consoleLog,
                ),
            ),
            favouriteController: new FavouriteController(
                viewRenderer: $viewRenderer,
                errorResponses: $errorResponses,
                auth: $auth,
                venues: $sqlVenues,
                favourites: $sqlFavourites,
                clock: $clock,
            ),
            listController: new ListController(
                viewRenderer: $viewRenderer,
                errorResponses: $errorResponses,
                townResolver: $townResolver,
                townCookie: $townCookie,
                townDirectory: $townDirectory,
                listVenuePageService: new ListVenuePageService(
                    cachedTexts: $redisCachedTexts,
                    venues: $sqlVenues,
                    clock: $clock,
                ),
            ),
            loginController: new LoginController(
                viewRenderer: $viewRenderer,
                errorResponses: $errorResponses,
                loginService: $this->loginService(
                    sqlAppUsers: $sqlAppUsers,
                    appUserPictureService: $appUserPictureService,
                    auth: $auth,
                ),
                loginAttempts: new LoginAttempts(
                    visitorSession: $visitorSession,
                    randomness: new SystemRandomness(),
                    clock: $clock,
                    log: $consoleLog,
                ),
            ),
            mapController: new MapController(
                viewRenderer: $viewRenderer,
                errorResponses: $errorResponses,
                townResolver: $townResolver,
                townCookie: $townCookie,
                mapPointsService: new MapPointsService(
                    zoomedOutPoints: $this->settings->environment === 'local'
                        ? ZoomedOutPoints::FromDatabase
                        : ZoomedOutPoints::FromCacheFiles,
                    venues: $sqlVenues,
                    clock: $clock,
                    mapCacheFileManager: new MapCacheFileManager(new LocalFiles(), self::MAP_CACHE_DIRECTORY),
                ),
            ),
            suggestController: new SuggestController(
                viewRenderer: $viewRenderer,
                formTokens: $formTokens,
                suggestions: new SqlSuggestions($postgresDatabase),
                auth: $auth,
            ),
            townController: new TownController($errorResponses, new TownSearchService($townDirectory)),
            venueController: new VenueController(
                viewRenderer: $viewRenderer,
                errorResponses: $errorResponses,
                auth: $auth,
                venues: $sqlVenues,
                favourites: $sqlFavourites,
                clock: $clock,
            ),
            errorResponses: $errorResponses,
        );
    }

    private function viewRenderer(Auth $auth): ViewRenderer
    {
        return new ViewRenderer(
            auth: $auth,
            mediaUrl: new MediaUrl($this->settings->mediaUrl),
            site: new DogCafeSite(),
            localFiles: new LocalFiles(),
            assetManifestPath: self::ASSET_MANIFEST_PATH,
        );
    }

    private function loginService(SqlAppUsers $sqlAppUsers, AppUserPictureService $appUserPictureService, Auth $auth): LoginService
    {
        $jsonApi = self::jsonApi(10_000);

        return new LoginService(
            googleClientId: $this->settings->google->id,
            discordClientId: $this->settings->discord->id,
            appUsers: $sqlAppUsers,
            appUserPictureService: $appUserPictureService,
            auth: $auth,
            google: new GoogleLogin(
                jsonApi: $jsonApi,
                accessTokens: new AccessTokens(
                    jsonApi: $jsonApi,
                    tokenUrl: 'https://oauth2.googleapis.com/token',
                    clientId: $this->settings->google->id,
                    clientSecret: $this->settings->google->secret,
                ),
                userUrl: 'https://www.googleapis.com/oauth2/v2/userinfo',
            ),
            discord: new DiscordLogin(
                jsonApi: $jsonApi,
                accessTokens: new AccessTokens(
                    jsonApi: $jsonApi,
                    tokenUrl: 'https://discordapp.com/api/oauth2/token',
                    clientId: $this->settings->discord->id,
                    clientSecret: $this->settings->discord->secret,
                ),
                userUrl: 'https://discordapp.com/api/users/@me',
            ),
            appUrl: $this->settings->url,
            log: self::log(),
        );
    }
}
