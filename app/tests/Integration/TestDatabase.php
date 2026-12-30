<?php

declare(strict_types=1);

namespace Tests\Integration;

use IanFlanagan\PhpDatabase\ConnectionSettings;
use IanFlanagan\PhpDatabase\Encryption;
use IanFlanagan\PhpDatabase\PostgresDatabase;
use IanFlanagan\PhpDatabase\Row;
use IanFlanagan\PhpDatabase\Statement;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpValueCollections\ImmutableList;
use LogicException;

/**
 * The server that tests/with-postgres.sh starts, with the app's tables
 */
final readonly class TestDatabase
{
    private function __construct()
    {
    }

    /**
     * The name of this run's own database. Infection runs the tests in several processes at once, and gives each of
     * those running a number of its own.
     */
    public static function name(): string
    {
        return 'test_' . (int) getenv('TEST_TOKEN');
    }

    /**
     * A connection to this run's own database there, once every table is empty.
     */
    public static function withEmptyTables(): PostgresDatabase
    {
        $name = self::name();
        $server = self::connection('postgres');

        if (self::rows($server, "SELECT 1 FROM pg_database WHERE datname = '{$name}'") === []) {
            self::execute($server, "CREATE DATABASE {$name}");
        }

        $database = self::connection($name);
        self::execute($database, 'TRUNCATE app_user, favourite, venue, suggest, town RESTART IDENTITY');

        return $database;
    }

    /**
     * What the SQL gives, each row by its columns' names.
     *
     * @return list<array<mixed>>
     */
    public static function rows(PostgresDatabase $database, string $sql): array
    {
        $result = $database->query(Statement::of(sql: $sql, parameters: []));

        if ($result instanceof Failure) {
            throw new LogicException("Broke the constraint {$result->error->constraint}");
        }

        return ImmutableList::fromArray($result->value)->map(static fn (Row $row): array => $row->columns)->items;
    }

    /**
     * Runs SQL that gives no rows.
     */
    public static function execute(PostgresDatabase $database, string $sql): void
    {
        $result = $database->execute(Statement::of(sql: $sql, parameters: []));

        if ($result instanceof Failure) {
            throw new LogicException("Broke the constraint {$result->error->constraint}");
        }
    }

    private static function connection(string $name): PostgresDatabase
    {
        $directory = getenv('TEST_POSTGRES_DIRECTORY');

        if ($directory === false) {
            throw new LogicException('Run these with task test:integration, which starts a Postgres server for them');
        }

        return PostgresDatabase::open(ConnectionSettings::of(
            host: $directory,
            port: 5432,
            database: $name,
            user: 'postgres',
            password: '',
            encryption: Encryption::None,
        ));
    }
}
