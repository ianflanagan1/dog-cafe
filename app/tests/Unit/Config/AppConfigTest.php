<?php

declare(strict_types=1);

namespace Tests\Unit\Config;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[RunTestsInSeparateProcesses]
final class AppConfigTest extends TestCase
{
    /** Every variable app.php requires, valid, so each test's one setting is all that differs */
    private const array VALID_ENV = [
        'APP_URL=https://example.test',
        'MEDIA_DRIVER=local',
        'MEDIA_URL=/media',
        'SESSION_REDIS_HOST=sessions.test',
    ];

    public function test_the_url_is_required(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('APP_URL');

        self::fail('It gave ' . get_debug_type($this->configWithEnv('APP_URL')));
    }

    public function test_an_empty_url_counts_as_missing(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('APP_URL');

        self::fail('It gave ' . get_debug_type($this->configWithEnv('APP_URL= ')));
    }

    public function test_the_url_is_stored_without_surrounding_whitespace_or_a_trailing_slash(): void
    {
        $this->assertSame('https://example.test', $this->configWithEnv('APP_URL= https://example.test/ ')['app']['url']);
    }

    public function test_the_sessions_server_is_required_so_that_sessions_are_never_kept_in_the_cache_by_mistake(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('SESSION_REDIS_HOST');

        self::fail('It gave ' . get_debug_type($this->configWithEnv('SESSION_REDIS_HOST')));
    }

    public function test_the_media_driver_is_required(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('MEDIA_DRIVER');

        self::fail('It gave ' . get_debug_type($this->configWithEnv('MEDIA_DRIVER')));
    }

    public function test_the_media_url_is_required(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('MEDIA_URL');

        self::fail('It gave ' . get_debug_type($this->configWithEnv('MEDIA_URL')));
    }

    public function test_the_media_url_is_stored_without_surrounding_whitespace_or_a_trailing_slash(): void
    {
        $this->assertSame('/media', $this->configWithEnv('MEDIA_URL= /media/ ')['media']['url']);
    }

    /**
     * @return array<string, array<string, ?scalar>>
     */
    private function configWithEnv(string $setting): array
    {
        foreach ([...self::VALID_ENV, $setting] as $assignment) {
            putenv($assignment); // @phpstan-ignore disallowed.function (each test runs in its own process, so the change can't leak)
        }

        /** @var array<string, array<string, ?scalar>> */
        $config = require CONFIG_PATH . '/app.php';

        return $config;
    }
}
