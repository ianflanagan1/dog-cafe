<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Database;

use App\Framework\Database\Database;
use App\Framework\Errors\SystemException;
use Override;
use PDO;
use PDOException;
use PDOStatement;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[AllowMockObjectsWithoutExpectations]
final class DatabaseTest extends TestCase
{
    /** @var array<int, mixed> The attributes set on the PDO connection */
    private array $attributes = [];

    private Database $database;

    /** @var MockObject&PDO */
    private MockObject $pdoMock;

    /** @var MockObject&PDOStatement */
    private MockObject $statementMock;

    #[Override]
    protected function setUp(): void
    {
        $this->pdoMock = $this->createMock(PDO::class);
        $this->statementMock = $this->createMock(PDOStatement::class);

        $this->database = new Database(
            config: [
            'driver' => 'sqlite',
            'host' => 'localhost',
            'port' => 0,
            'database' => ':memory:',
            'user' => 'user',
            'password' => 'pass',
        ],
            pdoFactory: fn (): MockObject&PDO => $this->pdoMock,
        );
    }

    public function test_the_connection_is_given_the_attributes_the_class_relies_on(): void
    {
        $this->pdoMock->method('setAttribute')
            ->willReturnCallback(function (int $attribute, mixed $value): bool {
                $this->attributes[$attribute] = $value;
                return true;
            });

        $this->pdoMock->method('prepare')->willReturn($this->statementMock);
        $this->statementMock->method('execute')->willReturn(true);

        $this->assertSame(
            0,
            $this->database->action(sql: 'DELETE FROM test', values: []),
        );

        $this->assertSame(PDO::ERRMODE_EXCEPTION, $this->attributes[PDO::ATTR_ERRMODE] ?? null);
        $this->assertSame(PDO::FETCH_ASSOC, $this->attributes[PDO::ATTR_DEFAULT_FETCH_MODE] ?? null);
        $this->assertFalse($this->attributes[PDO::ATTR_EMULATE_PREPARES] ?? null);
    }

    public function test_action_returns_row_count(): void
    {
        $this->pdoMock->expects($this->once())
            ->method('prepare')
            ->with('DELETE FROM test WHERE id = ?')
            ->willReturn($this->statementMock);

        $this->statementMock->expects($this->once())
            ->method('execute')
            ->with([1])
            ->willReturn(true);

        $this->statementMock->expects($this->once())
            ->method('rowCount')
            ->willReturn(3);

        $count = $this->database->action('DELETE FROM test WHERE id = ?', [1]);

        $this->assertSame(3, $count);
    }

    public function test_fetch_returns_row_array(): void
    {
        $this->pdoMock->method('prepare')->willReturn($this->statementMock);
        $this->statementMock->method('execute')->willReturn(true);
        $this->statementMock->method('fetch')->willReturn(['id' => 1, 'name' => 'test']);

        $row = $this->database->fetch(sql: 'SELECT * FROM test', values: []);

        $this->assertIsArray($row);
        $this->assertSame(
            ['id' => 1, 'name' => 'test'],
            $row,
        );
    }

    public function test_fetch_returns_null_if_no_result(): void
    {
        $this->pdoMock->method('prepare')->willReturn($this->statementMock);
        $this->statementMock->method('execute')->willReturn(true);
        $this->statementMock->method('fetch')->willReturn(false);

        $row = $this->database->fetch(sql: 'SELECT * FROM test', values: []);

        $this->assertNull($row);
    }

    public function test_fetch_all_returns_rows(): void
    {
        $this->pdoMock->method('prepare')->willReturn($this->statementMock);
        $this->statementMock->method('execute')->willReturn(true);
        $this->statementMock->method('fetchAll')->willReturn([
            ['id' => 1],
            ['id' => 2],
        ]);

        $rows = $this->database->fetchAll(sql: 'SELECT * FROM test', values: []);

        $this->assertCount(2, $rows);
    }

    public function test_fetch_column_returns_value(): void
    {
        $this->pdoMock->method('prepare')->willReturn($this->statementMock);
        $this->statementMock->method('execute')->willReturn(true);
        $this->statementMock->method('fetchColumn')->willReturn('value');

        $value = $this->database->fetchColumn(sql: 'SELECT col FROM test', values: []);

        $this->assertSame('value', $value);
    }

    public function test_fetch_all_column_return_array(): void
    {
        $this->pdoMock->method('prepare')->willReturn($this->statementMock);
        $this->statementMock->method('execute')->willReturn(true);
        $this->statementMock->method('fetchAll')->willReturn(['a', 'b']);

        $values = $this->database->fetchAllColumn(sql: 'SELECT col FROM test', values: []);

        $this->assertSame(
            ['a', 'b'],
            $values,
        );
    }

    public function test_insert_returns_id(): void
    {
        $this->pdoMock->method('prepare')->willReturn($this->statementMock);
        $this->pdoMock->method('lastInsertId')->willReturn('42');
        $this->statementMock->method('execute')->willReturn(true);
        $this->statementMock->method('rowCount')->willReturn(1);

        $id = $this->database->insert('INSERT INTO test (name) VALUES (?)', ['foo']);

        $this->assertSame(42, $id);
    }

    public function test_action_throws_system_exception_on_pdo_exception(): void
    {
        $this->pdoMock->method('prepare')->willThrowException(new PDOException('fail'));

        $this->expectExceptionObject(new SystemException('The database refused: DELETE FROM test'));

        self::fail('It gave ' . get_debug_type($this->database->action(sql: 'DELETE FROM test', values: [])));
    }

    public function test_an_insert_that_adds_no_row_is_refused_rather_than_giving_an_earlier_rows_id(): void
    {
        $this->pdoMock->method('prepare')->willReturn($this->statementMock);
        $this->statementMock->method('execute')->willReturn(true);
        $this->statementMock->method('rowCount')->willReturn(0);
        $this->pdoMock->method('lastInsertId')->willReturn('42');

        $this->expectException(RuntimeException::class);

        self::fail('It gave ' . $this->database->insert('INSERT INTO test (name) VALUES (?)', ['foo']));
    }

    public function test_insert_throws_runtime_exception_on_empty_id(): void
    {
        $this->pdoMock->method('prepare')->willReturn($this->statementMock);
        $this->statementMock->method('execute')->willReturn(true);
        $this->statementMock->method('rowCount')->willReturn(1);
        $this->pdoMock->method('lastInsertId')->willReturn('');

        $this->expectException(RuntimeException::class);

        self::fail('It gave ' . get_debug_type($this->database->insert('INSERT INTO test (name) VALUES (?)', ['foo'])));
    }
}
