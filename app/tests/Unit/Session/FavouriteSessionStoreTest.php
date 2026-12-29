<?php

declare(strict_types=1);

namespace Tests\Unit\Session;

use App\Framework\Database\Database;
use App\Framework\Session\Auth;
use App\Repositories\FavouriteRepository;
use App\Session\FavouriteSessionStore;
use PDO;
use PDOStatement;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\ArraySession;

final class FavouriteSessionStoreTest extends TestCase
{
    public function test_favourites_are_read_from_the_session(): void
    {
        $this->assertSame(
            [4, 5],
            $this->favouritesWithSessionValue([4, 5]),
        );
    }

    public function test_favourites_are_read_from_the_database_when_the_session_holds_no_list_of_them(): void
    {
        $this->assertSame(
            [1, 2],
            $this->favouritesWithSessionValue(null),
        );
        $this->assertSame(
            [1, 2],
            $this->favouritesWithSessionValue('4,5'),
        );
        $this->assertSame(
            [1, 2],
            $this->favouritesWithSessionValue([4, '5']),
        );
    }

    /**
     * @return list<int>
     */
    private function favouritesWithSessionValue(mixed $stored): array
    {
        $statement = self::createStub(PDOStatement::class);
        $statement->method('execute')->willReturn(true);
        $statement->method('fetchAll')->willReturn([1, 2]);
        $pdo = self::createStub(PDO::class);
        $pdo->method('prepare')->willReturn($statement);
        $database = new Database(
            config: ['driver' => 'pgsql', 'host' => 'localhost', 'port' => 0, 'database' => 'test', 'user' => 'user', 'password' => 'pass'],
            pdoFactory: static fn (): PDO => $pdo,
        );

        $session = new ArraySession();
        $auth = new Auth($session);
        $auth->login(id: 7, picture: null);
        $session->put('appUserFavourites', $stored);

        return new FavouriteSessionStore(
            session: $session,
            favouriteRepository: new FavouriteRepository($database),
            auth: $auth,
        )->getAll();
    }
}
