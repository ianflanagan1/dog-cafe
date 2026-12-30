<?php

declare(strict_types=1);

namespace Tests\Integration;

use IanFlanagan\PhpRedis\ConnectionSettings;
use IanFlanagan\PhpRedis\Encryption;
use IanFlanagan\PhpRedis\RedisDatabase;
use IanFlanagan\PhpRedis\Timeout;
use IanFlanagan\PhpResultType\Success;
use LogicException;

/**
 * The server that tests/with-redis.sh starts
 */
final readonly class TestRedis
{
    private function __construct()
    {
    }

    /**
     * A connection to it. All the tests share what it holds, so each uses keys of its own.
     */
    public static function database(): RedisDatabase
    {
        $port = getenv('TEST_REDIS_PORT');
        $password = getenv('TEST_REDIS_PASSWORD');
        $result = Timeout::fromMilliseconds(2_500);

        if ($port === false || $password === false || !$result instanceof Success) {
            throw new LogicException('Run these with task test:integration, which starts a Redis server for them');
        }

        return RedisDatabase::at(ConnectionSettings::of(
            host: '127.0.0.1',
            port: (int) $port,
            password: $password,
            encryption: Encryption::None,
            connectTimeout: $result->value,
            readTimeout: $result->value,
        ));
    }

    /**
     * The key for a test to use in place of that one. Infection runs the tests in several processes at once, and gives
     * each of those running a number of its own.
     *
     * @param non-empty-string $key
     * @return non-empty-string
     */
    public static function key(string $key): string
    {
        return $key . ':' . (int) getenv('TEST_TOKEN');
    }
}
