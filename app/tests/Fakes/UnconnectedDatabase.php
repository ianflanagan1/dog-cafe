<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Framework\Database\Database;
use LogicException;
use PDO;

/**
 * A Database for tests whose code never reaches it: the first query fails the test
 */
final class UnconnectedDatabase
{
    public static function create(): Database
    {
        return new Database(
            config: ['driver' => 'pgsql', 'port' => 5432, 'host' => 'unused', 'database' => 'unused', 'user' => 'unused', 'password' => 'unused'],
            pdoFactory: static fn (): PDO => throw new LogicException('This test does not expect a database query'),
        );
    }
}
