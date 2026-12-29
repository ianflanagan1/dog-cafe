<?php

declare(strict_types=1);

namespace Tests\Unit\Settings;

use App\Settings\LocalDisk;
use App\Settings\S3Bucket;
use App\Settings\SettingsError;
use App\Settings\Variable;
use IanFlanagan\PhpHttpServer\CookieTransport;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpSessions\HostOnly;
use IanFlanagan\PhpSessions\SharedDomain;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\ParsedSettings;

final class SettingsTest extends TestCase
{
    /**
     * @return Iterator<non-empty-string, array{array<value-of<Variable>, string>, SettingsError}>
     */
    public static function missingVariables(): Iterator
    {
        yield 'no address of the app' => [['APP_URL' => ' '], SettingsError::NoAppUrl];
        yield 'no server for sessions, which must never be kept in the cache by mistake' => [['SESSION_REDIS_HOST' => ''], SettingsError::NoSessionRedisHost];
        yield 'no address of the media' => [['MEDIA_URL' => ''], SettingsError::NoMediaUrl];
        yield 'no media driver' => [['MEDIA_DRIVER' => ''], SettingsError::UnknownMediaDriver];
        yield 'a media driver no one knows' => [['MEDIA_DRIVER' => 'ftp'], SettingsError::UnknownMediaDriver];
        yield 'no bucket for the driver that needs one' => [['MEDIA_DRIVER' => 's3'], SettingsError::NoMediaBucket];
    }

    /**
     * @param array<value-of<Variable>, string> $texts
     */
    #[DataProvider('missingVariables')]
    public function test_what_the_app_cannot_do_without_is_asked_for(array $texts, SettingsError $settingsError): void
    {
        $result = ParsedSettings::result($texts);

        $this->assertInstanceOf(Failure::class, $result);
        $this->assertSame($settingsError, $result->error);
    }

    public function test_addresses_are_kept_without_surrounding_whitespace_or_a_trailing_slash(): void
    {
        $settings = ParsedSettings::with(['APP_URL' => ' https://example.test/ ', 'MEDIA_URL' => ' /media/ ']);

        $this->assertSame('https://example.test', $settings->url);
        $this->assertSame('/media', $settings->mediaUrl);
    }

    public function test_an_unset_or_blank_variable_has_its_default(): void
    {
        $settings = ParsedSettings::with(['APP_ENV' => ' ', 'DB_CORE_PORT' => '']);

        $this->assertSame('production', $settings->environment);
        $this->assertSame('dog-cafe-postgres', $settings->postgresServer->host);
        $this->assertSame(5432, $settings->postgresServer->port);
        $this->assertSame('dog-cafe-cache', $settings->cacheServer->host);
        $this->assertSame(6379, $settings->sessionServer->port);
        $this->assertSame('', $settings->google->id);
    }

    public function test_each_server_and_login_provider_has_its_own_variables(): void
    {
        $settings = ParsedSettings::with([
            'DB_CORE_HOST'               => 'database.test',
            'DB_CORE_PORT'               => '1',
            'POSTGRES_DB'                => 'name',
            'POSTGRES_USER'              => 'user',
            'POSTGRES_PASSWORD'          => 'database-password',
            'REDIS_HOST'                 => 'cache.test',
            'REDIS_PORT'                 => '2',
            'REDIS_PASSWORD'             => 'cache-password',
            'SESSION_REDIS_PORT'         => '3',
            'SESSION_REDIS_PASSWORD'     => 'session-password',
            'GOOGLE_OAUTH_CLIENT_ID'     => 'google',
            'GOOGLE_OAUTH_CLIENT_SECRET' => 'google-secret',
            'DISCORD_CLIENT_ID'          => 'discord',
            'DISCORD_CLIENT_SECRET'      => 'discord-secret',
        ]);

        $this->assertSame(
            ['host' => 'database.test', 'port' => 1, 'database' => 'name', 'user' => 'user', 'password' => 'database-password'],
            get_object_vars($settings->postgresServer),
        );
        $this->assertSame(
            ['host' => 'cache.test', 'port' => 2, 'password' => 'cache-password'],
            get_object_vars($settings->cacheServer),
        );
        $this->assertSame(
            ['host' => 'sessions.test', 'port' => 3, 'password' => 'session-password'],
            get_object_vars($settings->sessionServer),
        );
        $this->assertSame(
            ['id' => 'google', 'secret' => 'google-secret'],
            get_object_vars($settings->google),
        );
        $this->assertSame(
            ['id' => 'discord', 'secret' => 'discord-secret'],
            get_object_vars($settings->discord),
        );
    }

    public function test_the_sessions_cookie_is_kept_to_the_requested_host_unless_a_domain_is_given(): void
    {
        $this->assertSame(HostOnly::HostOnly, ParsedSettings::with(['SESSION_DOMAIN' => ''])->sessionCookieDomain);

        $cookieDomain = ParsedSettings::with(['SESSION_DOMAIN' => 'example.test'])->sessionCookieDomain;
        $this->assertInstanceOf(SharedDomain::class, $cookieDomain);
        $this->assertSame('example.test', $cookieDomain->host);
    }

    public function test_cookies_are_sent_only_over_https_unless_allowed_over_http(): void
    {
        $this->assertSame(CookieTransport::HttpsOnly, ParsedSettings::with([])->cookieTransport);
        $this->assertSame(
            CookieTransport::HttpsOnly,
            ParsedSettings::with(['SESSION_SECURE_COOKIE' => ''])->cookieTransport,
        );
        $this->assertSame(
            CookieTransport::HttpsAndHttp,
            ParsedSettings::with(['SESSION_SECURE_COOKIE' => 'false'])->cookieTransport,
        );
    }

    public function test_media_is_kept_on_the_local_disk_or_in_a_bucket(): void
    {
        $this->assertSame(LocalDisk::LocalDisk, ParsedSettings::with(['MEDIA_DRIVER' => 'local'])->mediaStorage);

        $mediaStorage = ParsedSettings::with([
            'MEDIA_DRIVER'      => 's3',
            'MEDIA_S3_BUCKET'   => 'bucket',
            'MEDIA_S3_REGION'   => 'eu-west-2',
            'MEDIA_S3_ENDPOINT' => 'https://s3.example.test',
        ])->mediaStorage;
        $this->assertInstanceOf(S3Bucket::class, $mediaStorage);
        $this->assertSame(
            ['name' => 'bucket', 'region' => 'eu-west-2', 'endpoint' => 'https://s3.example.test'],
            get_object_vars($mediaStorage),
        );
    }
}
