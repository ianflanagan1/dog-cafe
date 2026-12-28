<?php

declare(strict_types=1);

namespace App\Framework\Database;

use App\Framework\Errors\SystemException;
use App\Framework\Support\Log;
use App\Framework\Support\StandardTypes;
use Closure;
use PDO;
use PDOException;
use PDOStatement;
use RuntimeException;
use SensitiveParameter;

/**
 * @mixin PDO
 *
 * @phpstan-import-type PosInt from StandardTypes
 * @phpstan-import-type NonNegInt from StandardTypes
 * @phpstan-type DatabaseConfig array{
 *      driver: string,
 *      port: int,
 *      host: string,
 *      database: string,
 *      user: string,
 *      password: string,
 * }
 * */
final class Database
{
    /** The code assumes these. They are not configurable */
    private const array REQUIRED_ATTRIBUTES = [
        PDO::ATTR_DEFAULT_FETCH_MODE    => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES      => false,
        PDO::ATTR_ERRMODE               => PDO::ERRMODE_EXCEPTION,
    ];

    private ?PDO $pdo = null;

    /**
     * @param DatabaseConfig $config
     * @param Closure(DatabaseConfig): PDO $pdoFactory
     */
    public function __construct(
        #[SensitiveParameter] private readonly array $config,
        private readonly Closure $pdoFactory,
    ) {
    }

    /**
     * Execute an action query (UPDATE/DELETE) and return affected row count.
     *
     * @param non-empty-string $sql
     * @param array<string|int, mixed> $values
     * @return NonNegInt
     */
    public function action(string $sql, array $values): int
    {
        try {
            $statement = $this->execute($sql, $values);
            $rows = $statement->rowCount();

        } catch (PDOException $pdoException) {
            $this->error($pdoException, $sql);
        }

        return $rows;
    }

    /**
     * Fetch a single row (or false if none). Caller must handle false if expecting possible absence.
     *
     * @param non-empty-string $sql
     * @param array<string|int, mixed> $values
     * @return ?array<string, mixed>
     */
    public function fetch(string $sql, array $values): ?array
    {
        try {
            $statement = $this->execute($sql, $values);
            $res = $statement->fetch(PDO::FETCH_ASSOC);

        } catch (PDOException $pdoException) {
            $this->error($pdoException, $sql);
        }

        if ($res === false) {
            return null;
        }

        return $res;
    }

    /**
     * Fetch all rows; guaranteed to return an array (empty if no rows).
     *
     * @param non-empty-string $sql
     * @param array<string|int, mixed> $values
     * @return list<array<string|int, mixed>>
     */
    public function fetchAll(string $sql, array $values): array
    {
        try {
            $statement = $this->execute($sql, $values);
            /** @var list<array<string|int, mixed>> */
            $res = $statement->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $pdoException) {
            $this->error($pdoException, $sql);
        }

        return $res;
    }

    /**
     * Fetch the first column from the next row of the result set (or false if none)
     *
     * @param non-empty-string $sql
     * @param array<string|int, mixed> $values
     */
    public function fetchColumn(string $sql, array $values): mixed
    {
        try {
            $statement = $this->execute($sql, $values);
            $res = $statement->fetchColumn(column: 0);

        } catch (PDOException $pdoException) {
            $this->error($pdoException, $sql);
        }

        return $res;
    }

    /**
     * Fetch the first column from all rows as a flat array.
     *
     * @param non-empty-string $sql
     * @param array<string|int, mixed> $values
     * @return list<mixed>
     */
    public function fetchAllColumn(string $sql, array $values): array
    {
        try {
            $statement = $this->execute($sql, $values);
            $res = $statement->fetchAll(PDO::FETCH_COLUMN, 0);

        } catch (PDOException $pdoException) {
            $this->error($pdoException, $sql);
        }

        assert(array_is_list($res), 'FETCH_COLUMN must return a list');

        return $res;
    }

    /**
     * Insert and return last insert ID as int; throws on failure.
     *
     * @param non-empty-string $sql
     * @param array<string|int, mixed> $values
     * @return PosInt
     */
    public function insert(string $sql, array $values): int
    {
        try {
            $rows = $this->execute($sql, $values)->rowCount();
            $lastInsertId = $this->connect()->lastInsertId();

        } catch (PDOException $pdoException) {
            $this->error($pdoException, $sql);
        }

        if ($rows === 0 || $lastInsertId === '' || $lastInsertId === false) {
            throw new RuntimeException('Insert did not produce an ID');
        }

        assert(ctype_digit($lastInsertId), 'ID must be an integer');

        $id = (int) $lastInsertId;

        assert($id > 0, 'ID must be positive');

        return $id;
    }

    /**
     * @param non-empty-string $sql
     * @param array<string|int, mixed> $values
     */
    private function execute(string $sql, array $values): PDOStatement
    {
        $statement = $this->connect()->prepare($sql);

        if ($statement === false) {
            throw new RuntimeException('Failed to prepare query');
        }

        if (!$statement->execute($values)) {
            throw new RuntimeException('Failed to execute query');
        }

        return $statement;
    }

    private function connect(): PDO
    {
        if (!$this->pdo instanceof PDO) {
            $pdo = ($this->pdoFactory)($this->config);

            foreach (self::REQUIRED_ATTRIBUTES as $attribute => $value) {
                $pdo->setAttribute($attribute, $value);
            }

            $this->pdo = $pdo;
        }

        return $this->pdo;
    }

    /**
     * @param non-empty-string $sql
     */
    private function error(PDOException $pdoException, string $sql): never
    {
        // Note: Don't Log bound values (potentially sensitive)
        Log::error('Database error:' . $pdoException->getMessage() . ' - ' . $sql);
        throw new SystemException();
    }
}
