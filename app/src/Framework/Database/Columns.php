<?php

declare(strict_types=1);

namespace App\Framework\Database;

use App\Framework\Support\StandardTypes;
use IanFlanagan\PhpDatabase\Row;
use IanFlanagan\PhpDatabase\SqlNull;
use UnexpectedValueException;

/**
 * Reads a row's columns as the types the app needs. Each throws UnexpectedValueException when the column holds anything
 * else, as only a mistake in the SQL or the data puts it there. The message has the column's name and not its value.
 *
 * @phpstan-import-type PosInt from StandardTypes
 * @phpstan-import-type NonNegInt from StandardTypes
 */
final readonly class Columns
{
    private function __construct()
    {
    }

    /**
     * @return PosInt
     */
    public static function id(Row $row, string $column): int
    {
        $value = $row->columns[$column] ?? null;

        return is_int($value) && $value > 0
            ? $value
            : throw self::unexpected($column, 'an ID');
    }

    /**
     * @return NonNegInt
     */
    public static function count(Row $row, string $column): int
    {
        $value = $row->columns[$column] ?? null;

        return is_int($value) && $value >= 0
            ? $value
            : throw self::unexpected($column, 'a count');
    }

    public static function integer(Row $row, string $column): int
    {
        $value = $row->columns[$column] ?? null;

        return is_int($value)
            ? $value
            : throw self::unexpected($column, 'an integer');
    }

    public static function float(Row $row, string $column): float
    {
        $value = $row->columns[$column] ?? null;

        return is_float($value)
            ? $value
            : throw self::unexpected($column, 'a float');
    }

    public static function boolean(Row $row, string $column): bool
    {
        $value = $row->columns[$column] ?? null;

        return is_bool($value)
            ? $value
            : throw self::unexpected($column, 'a boolean');
    }

    /**
     * @return non-empty-string
     */
    public static function text(Row $row, string $column): string
    {
        return self::textOrNull($row, $column) ?? throw self::unexpected($column, 'text');
    }

    /**
     * The text, or null when the column holds NULL or empty text.
     *
     * @return ?non-empty-string
     */
    public static function textOrNull(Row $row, string $column): ?string
    {
        $value = $row->columns[$column] ?? null;

        return match (true) {
            $value === SqlNull::Null, $value === '' => null,
            is_string($value) => $value,
            default => throw self::unexpected($column, 'text or NULL'),
        };
    }

    private static function unexpected(string $column, string $wanted): UnexpectedValueException
    {
        return new UnexpectedValueException("The column {$column} is not {$wanted}");
    }
}
