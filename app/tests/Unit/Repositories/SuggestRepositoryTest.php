<?php

declare(strict_types=1);

namespace Tests\Unit\Repositories;

use App\Framework\Database\Database;
use App\Framework\Session\Auth;
use App\Repositories\SuggestRepository;
use PDO;
use PDOStatement;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Fakes\ArraySession;

final class SuggestRepositoryTest extends TestCase
{
    public function test_a_suggestion_that_adds_no_row_is_refused(): void
    {
        $statement = self::createStub(PDOStatement::class);
        $statement->method('execute')->willReturn(true);
        $statement->method('rowCount')->willReturn(0);
        $pdo = self::createStub(PDO::class);
        $pdo->method('prepare')->willReturn($statement);
        $database = new Database(
            config: ['driver' => 'pgsql', 'host' => 'localhost', 'port' => 0, 'database' => 'test', 'user' => 'user', 'password' => 'pass'],
            pdoFactory: static fn (): PDO => $pdo,
        );

        $this->expectException(RuntimeException::class);

        new SuggestRepository($database, new Auth(new ArraySession()))->add('A cafe');
    }
}
