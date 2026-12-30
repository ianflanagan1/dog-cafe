<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Database;

use App\Framework\Database\Columns;
use Closure;
use IanFlanagan\PhpDatabase\Row;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;

final class ColumnsTest extends TestCase
{
    /**
     * @return Iterator<non-empty-string, array{Closure(Row): (int|float|string|null), mixed}>
     */
    public static function unexpectedValues(): Iterator
    {
        yield 'an ID of 0' => [static fn (Row $row): int => Columns::id($row, 'column'), 0];
        yield 'an ID that is text' => [static fn (Row $row): int => Columns::id($row, 'column'), '7'];
        yield 'a count below 0' => [static fn (Row $row): int => Columns::count($row, 'column'), -1];
        yield 'a count that is text' => [static fn (Row $row): int => Columns::count($row, 'column'), '7'];
        yield 'an integer that is NULL' => [static fn (Row $row): int => Columns::integer($row, 'column'), null];
        yield 'a float that is text' => [static fn (Row $row): float => Columns::float($row, 'column'), '51.5'];
        yield 'a boolean that is a number' => [static fn (Row $row): string => Columns::boolean($row, 'column') ? 'yes' : 'no', 1];
        yield 'text that is NULL' => [static fn (Row $row): string => Columns::text($row, 'column'), null];
        yield 'text that is empty' => [static fn (Row $row): string => Columns::text($row, 'column'), ''];
        yield 'optional text that is a number' => [static fn (Row $row): ?string => Columns::textOrNull($row, 'column'), 5];
    }

    public function test_each_column_is_read_as_its_type(): void
    {
        $row = Row::fromFetched(
            ['id' => 7, 'count' => 0, 'lat' => 51.5, 'is_bar' => false, 'name' => 'Bath', 'image' => null, 'area' => ''],
        );

        $this->assertSame(
            7,
            Columns::id($row, 'id'),
        );
        $this->assertSame(
            0,
            Columns::integer($row, 'count'),
        );
        $this->assertSame(
            0,
            Columns::count($row, 'count'),
        );
        $this->assertSame(
            51.5,
            Columns::float($row, 'lat'),
        );
        $this->assertSame(
            'Bath',
            Columns::text($row, 'name'),
        );
        $this->assertSame(
            'Bath',
            Columns::textOrNull($row, 'name'),
        );
        $this->assertFalse(Columns::boolean($row, 'is_bar'));
        $this->assertNull(Columns::textOrNull($row, 'image'));
        $this->assertNull(Columns::textOrNull($row, 'area'));
    }

    /**
     * @param Closure(Row): (int|float|string|null) $read
     */
    #[DataProvider('unexpectedValues')]
    public function test_a_column_of_another_type_is_refused_by_name(Closure $read, mixed $value): void
    {
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('The column column is not');

        self::fail('It gave ' . get_debug_type($read(Row::fromFetched(['column' => $value]))));
    }

    public function test_a_column_the_query_did_not_give_is_refused(): void
    {
        $this->expectException(UnexpectedValueException::class);

        self::fail('It gave ' . get_debug_type(Columns::textOrNull(Row::fromFetched([]), 'name')));
    }
}
