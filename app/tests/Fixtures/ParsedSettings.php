<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use App\Settings\Settings;
use App\Settings\SettingsError;
use App\Settings\Variable;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use LogicException;

/**
 * Settings from the variables that the app can't do without, and a test's own
 */
final readonly class ParsedSettings
{
    private const array NEEDED = [
        'APP_URL'            => 'https://example.test',
        'MEDIA_DRIVER'       => 'local',
        'MEDIA_URL'          => '/media',
        'SESSION_REDIS_HOST' => 'sessions.test',
    ];

    private function __construct()
    {
    }

    /**
     * @param array<value-of<Variable>, string> $texts
     */
    public static function with(array $texts): Settings
    {
        $result = self::result($texts);

        return $result instanceof Success
            ? $result->value
            : throw new LogicException($result->error->value);
    }

    /**
     * @param array<value-of<Variable>, string> $texts
     * @return Success<Settings>|Failure<SettingsError>
     */
    public static function result(array $texts): Success|Failure
    {
        return Settings::parse([...self::NEEDED, ...$texts]);
    }
}
