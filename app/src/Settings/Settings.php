<?php

declare(strict_types=1);

namespace App\Settings;

use IanFlanagan\PhpHttpServer\CookieTransport;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpResultType\Value;
use IanFlanagan\PhpSessions\CookieDomain;
use IanFlanagan\PhpSessions\HostOnly;
use IanFlanagan\PhpSessions\SharedDomain;
use SensitiveParameter;

/**
 * What the environment tells the app: where it runs, the servers it uses, and what it may know them by.
 */
final readonly class Settings implements Value
{
    /**
     * @param non-empty-string $url
     * @param non-empty-string $mediaUrl
     */
    private function __construct(
        public string $environment,
        public string $url,
        public PostgresServer $postgresServer,
        public RedisServer $cacheServer,
        public RedisServer $sessionServer,
        public CookieDomain $sessionCookieDomain,
        public CookieTransport $cookieTransport,
        public MediaStorage $mediaStorage,
        public string $mediaUrl,
        public OauthClient $google,
        public OauthClient $discord,
    ) {
    }

    /**
     * The settings that the variables hold. One that is blank counts as unset.
     *
     * @param array<value-of<Variable>, string> $texts What each variable that is set holds
     * @return Success<self>|Failure<SettingsError>
     */
    public static function parse(#[SensitiveParameter] array $texts): Success|Failure
    {
        $url = rtrim(
            string: self::text(
                texts: $texts,
                variable: Variable::AppUrl,
                default: '',
            ),
            characters: '/',
        );
        $sessionServer = self::redisServer(
            texts: $texts,
            host: self::text(
                texts: $texts,
                variable: Variable::SessionRedisHost,
                default: '',
            ),
            port: Variable::SessionRedisPort,
            password: Variable::SessionRedisPassword,
        );
        $mediaUrl = rtrim(
            string: self::text(
                texts: $texts,
                variable: Variable::MediaUrl,
                default: '',
            ),
            characters: '/',
        );
        $result = self::mediaStorage($texts);

        return match (true) {
            $url === ''                            => Failure::of(SettingsError::NoAppUrl),
            $sessionServer->host === ''            => Failure::of(SettingsError::NoSessionRedisHost),
            $mediaUrl === ''                       => Failure::of(SettingsError::NoMediaUrl),
            $result instanceof Failure => $result,
            $result instanceof Success => Success::of(new self(
                environment: self::text(
                    texts: $texts,
                    variable: Variable::AppEnv,
                    default: 'production',
                ),
                url: $url,
                postgresServer: self::postgresServer($texts),
                cacheServer: self::redisServer(
                    texts: $texts,
                    host: self::text(
                        texts: $texts,
                        variable: Variable::CacheRedisHost,
                        default: 'dog-cafe-cache',
                    ),
                    port: Variable::CacheRedisPort,
                    password: Variable::CacheRedisPassword,
                ),
                sessionServer: $sessionServer,
                sessionCookieDomain: self::sessionCookieDomain($texts),
                cookieTransport: self::cookieTransport($texts),
                mediaStorage: $result->value,
                mediaUrl: $mediaUrl,
                google: self::oauthClient(
                    texts: $texts,
                    id: Variable::GoogleClientId,
                    secret: Variable::GoogleClientSecret,
                ),
                discord: self::oauthClient(
                    texts: $texts,
                    id: Variable::DiscordClientId,
                    secret: Variable::DiscordClientSecret,
                ),
            )),
        };
    }

    /**
     * @param array<value-of<Variable>, string> $texts
     */
    private static function text(#[SensitiveParameter] array $texts, Variable $variable, string $default): string
    {
        $text = trim($texts[$variable->value] ?? '');

        return $text === '' ? $default : $text;
    }

    /**
     * @param array<value-of<Variable>, string> $texts
     */
    private static function postgresServer(#[SensitiveParameter] array $texts): PostgresServer
    {
        return PostgresServer::of(
            host: self::text(
                texts: $texts,
                variable: Variable::DatabaseHost,
                default: 'dog-cafe-postgres',
            ),
            port: (int) self::text(
                texts: $texts,
                variable: Variable::DatabasePort,
                default: '5432',
            ),
            database: self::text(
                texts: $texts,
                variable: Variable::DatabaseName,
                default: 'admin',
            ),
            user: self::text(
                texts: $texts,
                variable: Variable::DatabaseUser,
                default: 'admin',
            ),
            password: self::text(
                texts: $texts,
                variable: Variable::DatabasePassword,
                default: '',
            ),
        );
    }

    /**
     * @param array<value-of<Variable>, string> $texts
     */
    private static function redisServer(#[SensitiveParameter] array $texts, string $host, Variable $port, Variable $password): RedisServer
    {
        return RedisServer::of(
            host: $host,
            port: (int) self::text(
                texts: $texts,
                variable: $port,
                default: '6379',
            ),
            password: self::text(
                texts: $texts,
                variable: $password,
                default: '',
            ),
        );
    }

    /**
     * @param array<value-of<Variable>, string> $texts
     */
    private static function oauthClient(#[SensitiveParameter] array $texts, Variable $id, Variable $secret): OauthClient
    {
        return OauthClient::of(
            id: self::text(
                texts: $texts,
                variable: $id,
                default: '',
            ),
            secret: self::text(
                texts: $texts,
                variable: $secret,
                default: '',
            ),
        );
    }

    /**
     * @param array<value-of<Variable>, string> $texts
     */
    private static function sessionCookieDomain(#[SensitiveParameter] array $texts): CookieDomain
    {
        $domain = self::text(
            texts: $texts,
            variable: Variable::SessionDomain,
            default: '',
        );

        return $domain === '' ? HostOnly::HostOnly : SharedDomain::of($domain);
    }

    /**
     * @param array<value-of<Variable>, string> $texts
     */
    private static function cookieTransport(#[SensitiveParameter] array $texts): CookieTransport
    {
        $isSecure = filter_var(
            value: self::text(
                texts: $texts,
                variable: Variable::SecureCookies,
                default: 'true',
            ),
            filter: FILTER_VALIDATE_BOOL,
        );

        return $isSecure ? CookieTransport::HttpsOnly : CookieTransport::HttpsAndHttp;
    }

    /**
     * @param array<value-of<Variable>, string> $texts
     * @return Success<LocalDisk>|Success<S3Bucket>|Failure<SettingsError>
     */
    private static function mediaStorage(#[SensitiveParameter] array $texts): Success|Failure
    {
        $driver = self::text(
            texts: $texts,
            variable: Variable::MediaDriver,
            default: '',
        );
        $bucket = self::text(
            texts: $texts,
            variable: Variable::MediaS3Bucket,
            default: '',
        );

        return match (true) {
            $driver === 'local' => Success::of(LocalDisk::LocalDisk),
            $driver !== 's3'    => Failure::of(SettingsError::UnknownMediaDriver),
            $bucket === ''      => Failure::of(SettingsError::NoMediaBucket),
            default             => Success::of(S3Bucket::of(
                name: $bucket,
                region: self::text(
                    texts: $texts,
                    variable: Variable::MediaS3Region,
                    default: '',
                ),
                endpoint: self::text(
                    texts: $texts,
                    variable: Variable::MediaS3Endpoint,
                    default: '',
                ),
            )),
        };
    }
}
