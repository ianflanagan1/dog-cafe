<?php

declare(strict_types=1);

namespace Tests\Integration\Favourites;

use App\Favourites\SqlFavourites;
use Closure;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Integration\TestDatabase;

/**
 * What happens when the database refuses, which the constraints of the app's own table never have it do. A temporary
 * table hides that one for as long as the connection is open.
 */
#[Group('integration')]
final class SqlFavouritesTest extends TestCase
{
    /**
     * @return Iterator<non-empty-string, array{non-empty-string, Closure(SqlFavourites): int}>
     */
    public static function refusals(): Iterator
    {
        yield 'to add' => [
            'CREATE TEMPORARY TABLE favourite (app_user_id INTEGER, venue_id INTEGER, venue_ext_id TEXT, created_at TIMESTAMPTZ,
                CONSTRAINT favourite_refused CHECK (venue_id <> 9))',
            static function (SqlFavourites $sqlFavourites): int {
                $sqlFavourites->add(
                    appUserId: 1,
                    venueId: 9,
                    venueExtId: 'eef4d94e4a779554c6a3b9',
                );

                return 0;
            },
        ];
        yield 'to remove' => [
            'CREATE TEMPORARY TABLE favourite AS SELECT 1 AS app_user_id, 9 AS venue_id, true AS active;
                ALTER TABLE favourite ADD CONSTRAINT favourite_refused CHECK (active)',
            static function (SqlFavourites $sqlFavourites): int {
                $sqlFavourites->remove(appUserId: 1, venueId: 9);

                return 0;
            },
        ];
        yield 'to read' => [
            'CREATE DOMAIN pg_temp.refused AS INTEGER CONSTRAINT favourite_refused CHECK (VALUE <> 9);
                CREATE TEMPORARY VIEW favourite AS
                    SELECT 1 AS id, 1 AS app_user_id, true AS active, number::pg_temp.refused AS venue_id
                    FROM generate_series(9, 9) AS number',
            static fn (SqlFavourites $sqlFavourites): int => $sqlFavourites->venueIdsOf(1)->size(),
        ];
    }

    /**
     * @param non-empty-string $sql
     * @param Closure(SqlFavourites): int $use
     */
    #[DataProvider('refusals')]
    public function test_a_refusal_is_an_error(string $sql, Closure $use): void
    {
        $postgresDatabase = TestDatabase::withEmptyTables();

        foreach (explode(';', $sql) as $statement) {
            TestDatabase::execute($postgresDatabase, $statement);
        }

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('A favourite broke the constraint favourite_refused');

        self::fail('It gave ' . $use(new SqlFavourites($postgresDatabase)));
    }
}
