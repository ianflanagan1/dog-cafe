<?php

declare(strict_types=1);

namespace Tests\Unit\Config;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[RunTestsInSeparateProcesses]
final class AppConfigTest extends TestCase
{
    /**
     * @return array<string, array<string, ?scalar>>
     */
    private static function configWithEnv(string $setting): array
    {
        putenv($setting); // @phpstan-ignore disallowed.function (each test runs in its own process, so the change can't leak)

        /** @var array<string, array<string, ?scalar>> */
        $config = require CONFIG_PATH . '/app.php';

        return $config;
    }

    public function test_the_url_is_required(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('APP_URL');

        self::configWithEnv('APP_URL');
    }

    public function test_an_empty_url_counts_as_missing(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('APP_URL');

        self::configWithEnv('APP_URL= ');
    }

    public function test_the_url_is_stored_without_surrounding_whitespace_or_a_trailing_slash(): void
    {
        $this->assertSame('https://example.test', self::configWithEnv('APP_URL= https://example.test/ ')['app']['url']);
    }

    public function test_the_media_driver_is_required(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('MEDIA_DRIVER');

        self::configWithEnv('MEDIA_DRIVER');
    }

    public function test_the_media_url_is_required(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('MEDIA_URL');

        self::configWithEnv('MEDIA_URL');
    }

    public function test_the_media_url_is_stored_without_surrounding_whitespace_or_a_trailing_slash(): void
    {
        $this->assertSame('/media', self::configWithEnv('MEDIA_URL= /media/ ')['media']['url']);
    }
}
