<?php

declare(strict_types=1);

namespace Tests\Unit\Settings;

use App\Settings\EnvironmentSettings;
use App\Settings\SettingsError;
use IanFlanagan\PhpEnvironment\Environment;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[WithEnvironmentVariable('APP_URL', 'https://example.test')]
#[WithEnvironmentVariable('MEDIA_DRIVER', 'local')]
#[WithEnvironmentVariable('MEDIA_URL', '/media')]
final class EnvironmentSettingsTest extends TestCase
{
    #[WithEnvironmentVariable('SESSION_REDIS_HOST', 'sessions.test')]
    #[WithEnvironmentVariable('REDIS_HOST')]
    public function test_the_settings_are_those_of_the_environment(): void
    {
        $settings = new EnvironmentSettings(new Environment())->read();

        $this->assertSame('https://example.test', $settings->url);
        $this->assertSame('sessions.test', $settings->sessionServer->host);
        $this->assertSame('dog-cafe-cache', $settings->cacheServer->host);
    }

    #[WithEnvironmentVariable('SESSION_REDIS_HOST')]
    public function test_the_app_does_not_start_without_a_variable_it_needs(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(SettingsError::NoSessionRedisHost->value);

        self::fail('It gave ' . get_debug_type(new EnvironmentSettings(new Environment())->read()));
    }
}
