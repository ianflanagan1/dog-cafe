<?php

declare(strict_types=1);

use App\CachedTexts\CachedTexts;
use App\CachedTexts\RedisCachedTexts;
use App\Favourites\Favourites;
use App\Favourites\SqlFavourites;
use App\Framework\Config\Config;
use App\Framework\Http\Request;
use App\Framework\Media\MediaUrl;
use App\Framework\Routing\RouteRegistry;
use App\Framework\Session\Auth;
use App\Framework\Session\VisitorSession;
use App\Framework\View\Site;
use App\Framework\View\ViewRenderer;
use App\IpLocation\IpApiLocations;
use App\IpLocation\IpLocations;
use App\JsonApi\JsonApi;
use App\Login\AccessTokens;
use App\Login\DiscordLogin;
use App\Login\GoogleLogin;
use App\MapPoints\MapCacheFileManager;
use App\MapPoints\MapPointsService;
use App\Pictures\HttpPictureDownloads;
use App\Pictures\PictureDownloads;
use App\Services\AppUserPictureService;
use App\Services\LoginService;
use App\Suggestions\SqlSuggestions;
use App\Suggestions\Suggestions;
use App\Towns\SqlTowns;
use App\Towns\TownCookie;
use App\Towns\Towns;
use App\Users\AppUsers;
use App\Users\SqlAppUsers;
use App\Venues\SqlVenues;
use App\Venues\Venues;
use App\Views\DogCafeSite;
use AsyncAws\S3\S3Client;
use IanFlanagan\PhpClock\Clock;
use IanFlanagan\PhpClock\SystemClock;
use IanFlanagan\PhpDatabase\ConnectionSettings;
use IanFlanagan\PhpDatabase\Encryption;
use IanFlanagan\PhpDatabase\PostgresDatabase;
use IanFlanagan\PhpFiles\LocalFiles;
use IanFlanagan\PhpHttpClient\HttpClient;
use IanFlanagan\PhpHttpClient\HttpResponseLimit;
use IanFlanagan\PhpHttpClient\HttpTimeout;
use IanFlanagan\PhpHttpMessages\HttpHeader;
use IanFlanagan\PhpHttpServer\CookieTransport;
use IanFlanagan\PhpLog\ConsoleLog;
use IanFlanagan\PhpLog\Log;
use IanFlanagan\PhpRandomness\Randomness;
use IanFlanagan\PhpRandomness\SystemRandomness;
use IanFlanagan\PhpRedis\ConnectionSettings as RedisSettings;
use IanFlanagan\PhpRedis\Encryption as RedisEncryption;
use IanFlanagan\PhpRedis\RedisDatabase;
use IanFlanagan\PhpRedis\Timeout;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpSessions\HostOnly;
use IanFlanagan\PhpSessions\RedisSessions;
use IanFlanagan\PhpSessions\SentSessionId;
use IanFlanagan\PhpSessions\SessionCookie;
use IanFlanagan\PhpSessions\SessionLifetimes;
use IanFlanagan\PhpSessions\Sessions;
use IanFlanagan\PhpSessions\SharedDomain;
use League\Flysystem\AsyncAwsS3\AsyncAwsS3Adapter;
use League\Flysystem\Filesystem;
use League\Flysystem\FilesystemOperator;
use League\Flysystem\Local\LocalFilesystemAdapter;

$jsonApi = static function (HttpClient $httpClient, Log $log, int $timeoutMilliseconds): JsonApi {
    $httpTimeoutResult = HttpTimeout::fromMilliseconds($timeoutMilliseconds);
    $httpResponseLimitResult = HttpResponseLimit::fromBytes(1_000_000);
    $httpHeaderResult = HttpHeader::parse('user-agent', 'DogCafe/1.0');

    return $httpTimeoutResult instanceof Success && $httpResponseLimitResult instanceof Success && $httpHeaderResult instanceof Success
        ? new JsonApi(
            httpClient: $httpClient,
            httpTimeout: $httpTimeoutResult->value,
            httpResponseLimit: $httpResponseLimitResult->value,
            userAgent: $httpHeaderResult->value,
            log: $log,
        )
        : throw new RuntimeException('The timeout, the response limit or the user agent is not valid');
};

$redisDatabase = static function (string $host, int $port, #[SensitiveParameter] string $password): RedisDatabase {
    $result = Timeout::fromMilliseconds(2_500);

    return $result instanceof Success
        ? RedisDatabase::at(RedisSettings::of(
            host: $host,
            port: $port,
            password: $password,
            encryption: RedisEncryption::None, // The server is on a private network (README.md, Production)
            connectTimeout: $result->value,
            readTimeout: $result->value,
        ))
        : throw new RuntimeException("Redis's timeout is not valid");
};

$cookieTransport = static fn (Config $config): CookieTransport => $config->get('cookies')['httpsOnly'] === false
    ? CookieTransport::HttpsAndHttp
    : CookieTransport::HttpsOnly;

return [
    // assign concrete class to calls for interfaces
    CachedTexts::class => RedisCachedTexts::class,
    Sessions::class => RedisSessions::class,
    IpLocations::class => IpApiLocations::class,
    PictureDownloads::class => HttpPictureDownloads::class,
    Randomness::class => SystemRandomness::class,
    Clock::class => SystemClock::class,
    Log::class => ConsoleLog::class,
    Site::class => DogCafeSite::class,
    Suggestions::class => SqlSuggestions::class,
    AppUsers::class => SqlAppUsers::class,
    Favourites::class => SqlFavourites::class,
    Towns::class => SqlTowns::class,
    Venues::class => SqlVenues::class,

    // complex class setup
    Config::class => function (): Config {
        /** @var array<string, array<string, ?scalar>> */
        $config = require CONFIG_PATH . '/app.php';

        return new Config($config);
    },
    PostgresDatabase::class => function (Config $config): PostgresDatabase {
        /**
         * @var array{
         *      port: int,
         *      host: non-empty-string,
         *      database: non-empty-string,
         *      user: non-empty-string,
         *      password: non-empty-string,
         * }
         */
        $dbConfig = $config->get('dbCore');

        return PostgresDatabase::open(ConnectionSettings::of(
            host: $dbConfig['host'],
            port: $dbConfig['port'],
            database: $dbConfig['database'],
            user: $dbConfig['user'],
            password: $dbConfig['password'],
            encryption: Encryption::None, // The server is on a private network (README.md, Production)
        ));
    },
    SessionLifetimes::class => static function (): SessionLifetimes {
        $result = SessionLifetimes::parse(365 * 86_400, 365 * 86_400);

        return $result instanceof Success
            ? $result->value
            : throw new RuntimeException("Sessions' lifetimes are not valid: {$result->error->name}");
    },
    SessionCookie::class => static function (Config $config, SessionLifetimes $sessionLifetimes) use ($cookieTransport): SessionCookie {
        $domain = $config->get('cookies')['domain'];

        return SessionCookie::of(
            name: 'DOGCAFEID',
            domain: is_string($domain) && $domain !== '' ? SharedDomain::of($domain) : HostOnly::HostOnly,
            transport: $cookieTransport($config),
            lifetimes: $sessionLifetimes,
        );
    },
    RedisSessions::class => function (Config $config, SessionLifetimes $sessionLifetimes) use ($redisDatabase): RedisSessions {
        /**
         * @var array{
         *      host: non-empty-string,
         *      port: int,
         *      password: non-empty-string,
         * }
         */
        $redisConfig = $config->get('sessionRedis');

        return new RedisSessions(
            redis: $redisDatabase(
                host: $redisConfig['host'],
                port: $redisConfig['port'],
                password: $redisConfig['password'],
            ),
            keyPrefix: 'dog-cafe:session:',
            lifetimes: $sessionLifetimes,
        );
    },
    VisitorSession::class => static function (
        Request $request,
        Sessions $sessions,
        SessionCookie $sessionCookie,
        Clock $clock,
        Randomness $randomness,
    ): VisitorSession {
        $text = $request->cookie($sessionCookie->name);

        return new VisitorSession(
            sessions: $sessions,
            sessionCookie: $sessionCookie,
            clock: $clock,
            randomness: $randomness,
            sentSessionId: $text === null ? null : SentSessionId::fromText($text),
        );
    },
    RedisCachedTexts::class => function (Config $config) use ($redisDatabase): RedisCachedTexts {
        /**
         * @var array{
         *      host: non-empty-string,
         *      port: int,
         *      password: non-empty-string,
         * }
         */
        $redisConfig = $config->get('redis');

        return new RedisCachedTexts($redisDatabase(
            host: $redisConfig['host'],
            port: $redisConfig['port'],
            password: $redisConfig['password'],
        ));
    },
    TownCookie::class => static fn (Config $config): TownCookie => new TownCookie($cookieTransport($config)),
    // Media storage: local disk in dev, an S3 bucket in production (config/app.php `media`)
    FilesystemOperator::class => function (Config $config): FilesystemOperator {
        $mediaConfig = $config->get('media');

        $adapter = match ($mediaConfig['driver']) {
            'local' => new LocalFilesystemAdapter(MEDIA_PATH),
            's3'    => new AsyncAwsS3Adapter(
                // Credentials come from the environment: AWS_ACCESS_KEY_ID and AWS_SECRET_ACCESS_KEY, or the instance's role
                client: new S3Client(array_filter(
                    array: [
                        'region'    => $mediaConfig['s3Region'],
                        'endpoint'  => $mediaConfig['s3Endpoint'],
                    ],
                    callback: static fn (mixed $value): bool => is_string($value) && $value !== '',
                )),
                bucket: is_string($mediaConfig['s3Bucket']) && $mediaConfig['s3Bucket'] !== ''
                    ? $mediaConfig['s3Bucket']
                    : throw new RuntimeException('MEDIA_S3_BUCKET is required when MEDIA_DRIVER is s3'),
            ),
            default => throw new RuntimeException('MEDIA_DRIVER must be local or s3'),
        };

        return new Filesystem($adapter);
    },
    MediaUrl::class => function (Config $config): MediaUrl {
        /**
         * @var array{
         *      url: non-empty-string,
         * }
         */
        $mediaConfig = $config->get('media');

        return new MediaUrl($mediaConfig['url']);
    },
    ViewRenderer::class => fn (Auth $auth, MediaUrl $mediaUrl, Site $site, LocalFiles $localFiles): ViewRenderer => new ViewRenderer(
        auth: $auth,
        mediaUrl: $mediaUrl,
        site: $site,
        localFiles: $localFiles,
        assetManifestPath: ASSET_MANIFEST_PATH,
    ),
    RouteRegistry::class => function (CachedTexts $cachedTexts): RouteRegistry {
        /** @var list<class-string> */
        $controllers = require CONFIG_PATH . '/routerRegisterFromAttributes.php';

        $router = new RouteRegistry($cachedTexts);
        $router->start($controllers);
        return $router;
    },
    HttpPictureDownloads::class => static function (HttpClient $httpClient, Log $log): HttpPictureDownloads {
        $httpTimeoutResult = HttpTimeout::fromMilliseconds(30_000);
        $httpResponseLimitResult = HttpResponseLimit::fromBytes(5_000_000); // Held in memory, within php.ini's memory_limit
        $httpHeaderResult = HttpHeader::parse('user-agent', 'DogCafe/1.0');

        return $httpTimeoutResult instanceof Success && $httpResponseLimitResult instanceof Success && $httpHeaderResult instanceof Success
            ? new HttpPictureDownloads(
                httpClient: $httpClient,
                httpTimeout: $httpTimeoutResult->value,
                httpResponseLimit: $httpResponseLimitResult->value,
                userAgent: $httpHeaderResult->value,
                log: $log,
            )
            : throw new RuntimeException('The timeout, the response limit or the user agent is not valid');
    },
    IpApiLocations::class => static fn (HttpClient $httpClient, Log $log): IpApiLocations => new IpApiLocations(
        jsonApi: $jsonApi(
            httpClient: $httpClient,
            log: $log,
            timeoutMilliseconds: 5_000,
        ), // A page waits for the answer
        log: $log,
    ),
    JsonApi::class => static fn (HttpClient $httpClient, Log $log): JsonApi => $jsonApi(
        httpClient: $httpClient,
        log: $log,
        timeoutMilliseconds: 10_000,
    ),
    GoogleLogin::class => function (Config $config, JsonApi $jsonApi): GoogleLogin {
        /**
         * @var array{
         *      googleClientId: non-empty-string,
         *      googleClientSecret: non-empty-string,
         * }
         */
        $loginProvidersConfig = $config->get('loginProviders');

        return new GoogleLogin(
            jsonApi: $jsonApi,
            accessTokens: new AccessTokens(
                jsonApi: $jsonApi,
                tokenUrl: 'https://oauth2.googleapis.com/token',
                clientId: $loginProvidersConfig['googleClientId'],
                clientSecret: $loginProvidersConfig['googleClientSecret'],
            ),
        );
    },
    DiscordLogin::class => function (Config $config, JsonApi $jsonApi): DiscordLogin {
        /**
         * @var array{
         *      discordClientId: non-empty-string,
         *      discordClientSecret: non-empty-string,
         * }
         */
        $loginProvidersConfig = $config->get('loginProviders');

        return new DiscordLogin(
            jsonApi: $jsonApi,
            accessTokens: new AccessTokens(
                jsonApi: $jsonApi,
                tokenUrl: 'https://discordapp.com/api/oauth2/token',
                clientId: $loginProvidersConfig['discordClientId'],
                clientSecret: $loginProvidersConfig['discordClientSecret'],
            ),
        );
    },
    LoginService::class => function (
        Config $config,
        AppUsers $appUsers,
        AppUserPictureService $appUserPictureService,
        Auth $auth,
        GoogleLogin $googleLogin,
        DiscordLogin $discordLogin,
        Log $log,
    ): LoginService {
        /**
         * @var array{
         *      googleClientId: non-empty-string,
         *      discordClientId: non-empty-string,
         * }
         */
        $loginProvidersConfig = $config->get('loginProviders');

        /**
         * @var array{
         *      url: non-empty-string,
         * }
         */
        $appConfig = $config->get('app');

        return new LoginService(
            config: $loginProvidersConfig,
            appUsers: $appUsers,
            appUserPictureService: $appUserPictureService,
            auth: $auth,
            google: $googleLogin,
            discord: $discordLogin,
            appUrl: $appConfig['url'],
            log: $log,
        );
    },
    MapPointsService::class => function (Venues $venues, Config $config, Clock $clock, LocalFiles $localFiles): MapPointsService {
        /**
         * @var array{
         *      app_env: non-empty-string,
         * }
         */
        $appConfig = $config->get('app');

        /**
         * @var array<int<0, 22>, array{
         *      latClusterLimit: float,
         *      lngClusterLimit: float,
         *      latChunkSize: float,
         *      lngChunkSize: float,
         *      chunkDecimals: int<1, max>,
         * }>
         */
        $zoomLevelProperties = require CONFIG_PATH . '/mapZoomLevelProperties.php';

        return new MapPointsService(
            config: $appConfig,
            zoomLevelProperties: $zoomLevelProperties,
            venues: $venues,
            clock: $clock,
            mapCacheFileManager: new MapCacheFileManager($localFiles, CACHE_FILE_PATH),
        );
    }
];
