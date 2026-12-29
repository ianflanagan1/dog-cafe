<?php

declare(strict_types=1);

namespace App\Framework\Database;

use App\Framework\Support\StandardTypes;
use UnexpectedValueException;

/**
 * @phpstan-import-type PosInt from StandardTypes
 * @phpstan-import-type NonNegInt from StandardTypes
 */
final readonly class GenericRepository
{
    public function __construct(
        private Database $database,
    ) {
    }

    public static function getOrderByString(string $orderBy): string
    {
        return $orderBy !== ''
            ? "ORDER BY {$orderBy}"
            : '';
    }

    /**
     * @param NonNegInt $limit
     */
    public static function getLimitString(int $limit): string
    {
        return $limit > 0
            ? "LIMIT {$limit}"
            : '';
    }

    /**
     * @param NonNegInt $offset
     */
    public static function getOffsetString(int $offset): string
    {
        return $offset > 0
            ? "OFFSET {$offset}"
            : '';
    }

    /**
     * @param NonNegInt $totalPages
     * @param PosInt $page
     */
    public static function pageHasItems(int $totalPages, int $page): bool
    {
        return $totalPages > 0 && $page <= $totalPages;
    }

    /**
     * @param non-empty-string $columns
     * @param non-empty-string $table
     * @param non-empty-string $where
     * @return ?array<string, ?scalar>
     */
    public function findRow(string $columns, string $table, string $where, bool|float|int|string|null $parameter): ?array
    {
        /** @var ?array<string, ?scalar> */

        $res = $this->database->fetch(
            sql: "SELECT {$columns}
            FROM {$table}
            WHERE {$where} = ?
            LIMIT 1",
            values: [$parameter],
        );

        return $res;
    }

    /**
     * @param non-empty-string $selectColumn
     * @param non-empty-string $table
     * @param non-empty-string $where
     */
    public function findValue(string $selectColumn, string $table, string $where, bool|float|int|string|null $parameter): bool|float|int|string|null
    {
        /** @var ?scalar */

        $res = $this->database->fetchColumn(
            sql: "SELECT {$selectColumn}
            FROM {$table}
            WHERE {$where} = ?
            LIMIT 1",
            values: [$parameter],
        );

        return $res;
    }

    /**
     * @param non-empty-string $columns
     * @param non-empty-string $table
     * @param non-empty-string $where
     * @param NonNegInt $limit
     * @param NonNegInt $offset
     * @return list<array<string, ?scalar>>
     */
    public function fetchRows(
        string $columns,
        string $table,
        string $where,
        bool|float|int|string|null $parameter,
        string $orderBy,
        int $limit,
        int $offset,
    ): array {
        $orderBySql = self::getOrderByString($orderBy);
        $limitSql = self::getLimitString($limit);
        $offsetSql = self::getOffsetString($offset);

        /** @var list<array<string, ?scalar>> */

        $res = $this->database->fetchAll(
            sql: "SELECT {$columns}
            FROM {$table}
            WHERE {$where}
            {$orderBySql}
            {$limitSql}
            {$offsetSql}",
            values: [$parameter],
        );

        return $res;
    }

    /**
     * @param non-empty-string $columns
     * @param non-empty-string $table
     * @return ?array<string, ?scalar>
     */
    public function findRowWithSqlWhere(string $columns, string $table, SqlWhere $sqlWhere): ?array
    {
        /** @var ?array<string, ?scalar> */

        $res = $this->database->fetch(
            sql: "SELECT {$columns}
            FROM {$table}
            {$sqlWhere->toSql()}
            LIMIT 1",
            values: $sqlWhere->parameters,
        );

        return $res;
    }

    /**
     * @param non-empty-string $columns
     * @param non-empty-string $table
     * @param NonNegInt $limit
     * @param NonNegInt $offset
     * @return list<array<string, ?scalar>>
     */
    public function fetchRowsWithSqlWhere(
        string $columns,
        string $table,
        SqlWhere $sqlWhere,
        string $orderBy,
        int $limit,
        int $offset,
    ): array {
        $orderBySql = self::getOrderByString($orderBy);
        $limitSql = self::getLimitString($limit);
        $offsetSql = self::getOffsetString($offset);

        /** @var list<array<string, ?scalar>> */

        $res = $this->database->fetchAll(
            sql: "SELECT {$columns}
            FROM {$table}
            {$sqlWhere->toSql()}
            {$orderBySql}
            {$limitSql}
            {$offsetSql}",
            values: $sqlWhere->parameters,
        );

        return $res;
    }

    /**
     * @return NonNegInt
     */
    public function getTotal(SqlWhere $sqlWhere, string $table): int
    {
        $res = $this->database->fetchColumn(
            sql: "SELECT COUNT(id)
            FROM {$table}
            {$sqlWhere->toSql()}",
            values: $sqlWhere->parameters,
        );

        if (!is_int($res) || $res < 0) {
            throw new UnexpectedValueException("Counting the rows of {$table} gave no count");
        }

        return $res;
    }

    /**
     * @param PosInt $pageSize
     * @return NonNegInt
     */
    public function getTotalPages(SqlWhere $sqlWhere, string $table, int $pageSize): int
    {
        $total = $this->getTotal($sqlWhere, $table);

        /** @phpstan-var NonNegInt */
        $totalPages = (int) ceil($total / $pageSize);

        return $totalPages;
    }
}
