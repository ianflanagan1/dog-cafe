<?php

declare(strict_types=1);

use App\Favourites\Favourites;
use App\Favourites\SqlFavourites;
use App\Framework\Cache\RedisCache;
use App\Framework\Config\Config;
use App\Framework\Database\Database;
use App\Framework\Media\MediaUrl;
use App\Framework\Routing\RouteRegistry;
use App\Framework\Session\Auth;
use App\Framework\Session\CookieSenderInterface;
use App\Framework\Session\PhpCookieSender;
use App\Framework\Session\Session;
use App\Framework\Session\SessionInterface;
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
use App\Repositories\VenueRepository;
use App\Services\AppUserPictureService;
use App\Services\LoginService;
use App\Session\FavouriteSessionStore;
use App\Suggestions\SqlSuggestions;
use App\Suggestions\Suggestions;
use App\Towns\SqlTowns;
use App\Towns\Towns;
use App\Users\AppUsers;
use App\Users\SqlAppUsers;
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
use IanFlanagan\PhpLog\ConsoleLog;
use IanFlanagan\PhpLog\Log;
use IanFlanagan\PhpRandomness\Randomness;
use IanFlanagan\PhpRandomness\SystemRandomness;
use IanFlanagan\PhpResultType\Success;
use League\Flysystem\AsyncAwsS3\AsyncAwsS3Adapter;
use League\Flysystem\Filesystem;
use League\Flysystem\FilesystemOperator;
use League\Flysystem\Local\LocalFilesystemAdapter;
use Psr\SimpleCache\CacheInterface;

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

return [
    // assign concrete class to calls for interfaces
    CacheInterface::class => RedisCache::class,
    SessionInterface::class => Session::class,
    IpLocations::class => IpApiLocations::class,
    PictureDownloads::class => HttpPictureDownloads::class,
    Randomness::class => SystemRandomness::class,
    Clock::class => SystemClock::class,
    Log::class => ConsoleLog::class,
    CookieSenderInterface::class => PhpCookieSender::class,
    Site::class => DogCafeSite::class,
    Suggestions::class => SqlSuggestions::class,
    AppUsers::class => SqlAppUsers::class,
    Favourites::class => SqlFavourites::class,
    Towns::class => SqlTowns::class,

    // complex class setup
    Config::class => function (): Config {
        /** @var array<string, array<string, ?scalar>> */
        $config = require CONFIG_PATH . '/app.php';

        return new Config($config);
    },
    Database::class => function (Config $config): Database {
        /**
         * @var array{
         *      driver: non-empty-string,
         *      port: int,
         *      host: non-empty-string,
         *      database: non-empty-string,
         *      user: non-empty-string,
         *      password: non-empty-string,
         * }
         */
        $dbConfig = $config->get('dbCore');

        // This is moved outside the Database class to aid unit testing
        /**
         * @param array{
         *      driver: string,
         *      port: int,
         *      host: string,
         *      database: string,
         *      user: string,
         *      password: string,
         * } $config
         */
        $pdoFactory = function (#[SensitiveParameter] array $config): PDO {
            try {
                $pdo = PDO::connect(
                    dsn: sprintf(
                        '%s:host=%s;port=%d;dbname=%s;',
                        $config['driver'],
                        $config['host'],
                        $config['port'],
                        $config['database'],
                    ),
                    username: $config['user'],
                    password: $config['password'],
                );
            } catch (PDOException $pdoException) {
                throw new RuntimeException(
                    message: 'Failed to connect to database: ' . $pdoException->getMessage(),
                    code: (int) $pdoException->getCode(),
                    previous: $pdoException,
                );
            }

            return $pdo;
        };
        return new Database($dbConfig, $pdoFactory);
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
    Session::class => function (Config $config, CookieSenderInterface $cookieSender): Session {
        /**
         * @var array{
         *      host: non-empty-string,
         *      port: int,
         *      password: non-empty-string,
         * }
         */
        $redisConfig = $config->get('sessionRedis');

        /** @var array<string, scalar> */
        $sessionConfig = $config->get('session');

        return new Session(
            startOptions: Session::redisStartOptions($redisConfig, $sessionConfig),
            cookieSender: $cookieSender,
        );
    },
    RedisCache::class => function (Config $config): RedisCache {
        /**
         * @var array{
         *      host: non-empty-string,
         *      port: int,
         *      password: non-empty-string,
         * }
         */
        $redisConfig = $config->get('redis');

        $redisFactory = function () use ($redisConfig): Redis {
            $redis = new Redis();
            $redis->connect($redisConfig['host'], $redisConfig['port']);
            $redis->auth($redisConfig['password']);
            return $redis;
        };

        return new RedisCache($redisFactory);
    },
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
    RouteRegistry::class => function (CacheInterface $cache): RouteRegistry {
        /** @var list<class-string> */
        $controllers = require CONFIG_PATH . '/routerRegisterFromAttributes.php';

        $router = new RouteRegistry($cache);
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
        SessionInterface $session,
        FavouriteSessionStore $favouriteSessionStore,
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
            session: $session,
            favouriteSessionStore: $favouriteSessionStore,
            appUserPictureService: $appUserPictureService,
            auth: $auth,
            google: $googleLogin,
            discord: $discordLogin,
            appUrl: $appConfig['url'],
            log: $log,
        );
    },
    MapPointsService::class => function (VenueRepository $venueRepository, Config $config, Clock $clock, LocalFiles $localFiles): MapPointsService {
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
            venueRepository: $venueRepository,
            clock: $clock,
            mapCacheFileManager: new MapCacheFileManager($localFiles, CACHE_FILE_PATH),
        );
    }
];
