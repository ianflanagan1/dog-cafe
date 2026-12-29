<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Database;

use App\Framework\Database\Database;
use App\Framework\Database\GenericRepository;
use App\Framework\Database\SqlWhere;
use Closure;
use PDO;
use PDOStatement;
use PHPUnit\Framework\TestCase;

final class GenericRepositoryTest extends TestCase
{
    /** The SQL last prepared */
    private string $prepared = '';

    public function test_fetch_rows_applies_the_limit_and_offset(): void
    {
        $sql = $this->sqlOf(
            static fn (GenericRepository $genericRepository): array => $genericRepository->fetchRows(
                columns: 'id',
                table: 'town',
                where: 'name = ?',
                parameter: 'Bath',
                orderBy: 'name',
                limit: 10,
                offset: 20,
            ),
        );

        $this->assertMatchesRegularExpression('/LIMIT 10\s+OFFSET 20/', $sql);
    }

    public function test_fetch_rows_with_sql_where_applies_the_limit_and_offset(): void
    {
        $sql = $this->sqlOf(
            static fn (GenericRepository $genericRepository): array => $genericRepository->fetchRowsWithSqlWhere(
                columns: 'id',
                table: 'town',
                sqlWhere: new SqlWhere(statements: [], parameters: []),
                orderBy: 'name',
                limit: 10,
                offset: 20,
            ),
        );

        $this->assertMatchesRegularExpression('/LIMIT 10\s+OFFSET 20/', $sql);
    }

    /**
     * The SQL the repository prepares when $query runs
     *
     * @param Closure(GenericRepository): (array<mixed>|null) $query
     */
    private function sqlOf(Closure $query): string
    {
        $statement = self::createStub(PDOStatement::class);
        $statement->method('execute')->willReturn(true);
        $statement->method('fetchAll')->willReturn([]);

        $pdo = self::createStub(PDO::class);
        $pdo->method('prepare')->willReturnCallback(function (string $sql) use ($statement): PDOStatement {
            $this->prepared = $sql;
            return $statement;
        });

        $database = new Database(
            config: ['driver' => 'pgsql', 'host' => 'localhost', 'port' => 0, 'database' => 'test', 'user' => 'user', 'password' => 'pass'],
            pdoFactory: static fn (): PDO => $pdo,
        );

        $this->assertContains(
            $query(new GenericRepository($database)),
            [null, []],
        );

        return $this->prepared;
    }
}
