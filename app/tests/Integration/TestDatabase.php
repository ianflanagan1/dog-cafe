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
     * A connection to it, once every table is empty.
     */
    public static function withEmptyTables(): PostgresDatabase
    {
        $directory = getenv('TEST_POSTGRES_DIRECTORY');

        if ($directory === false) {
            throw new LogicException('Run these with task test:integration, which starts a Postgres server for them');
        }

        $database = PostgresDatabase::open(ConnectionSettings::of(
            host: $directory,
            port: 5432,
            database: 'postgres',
            user: 'postgres',
            password: '',
            encryption: Encryption::None,
        ));
        $result = $database->execute(Statement::of(
            sql: 'TRUNCATE app_user, favourite, venue, suggest, town RESTART IDENTITY',
            parameters: [],
        ));

        if ($result instanceof Failure) {
            throw new LogicException("Broke the constraint {$result->error->constraint}");
        }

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
}
