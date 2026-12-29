<?php

declare(strict_types=1);

namespace Tests\Unit\Repositories;

use App\Framework\Database\Database;
use App\Framework\Database\GenericRepository;
use App\Repositories\AppUserRepository;
use PDO;
use PDOStatement;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class AppUserRepositoryTest extends TestCase
{
    public function test_a_picture_for_a_user_who_does_not_exist_is_refused(): void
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

        new AppUserRepository($database, new GenericRepository($database))->updatePicture(id: 1, picture: 'me.jpg');
    }
}
