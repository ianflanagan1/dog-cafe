<?php

declare(strict_types=1);

namespace Tests\Integration\Users;

use App\Users\SqlAppUsers;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Integration\TestDatabase;

/**
 * What only the users of a real database have.
 */
#[Group('integration')]
final class SqlAppUsersTest extends TestCase
{
    public function test_a_users_name_is_saved(): void
    {
        $postgresDatabase = TestDatabase::withEmptyTables();
        $sqlAppUsers = new SqlAppUsers($postgresDatabase);

        $named = $sqlAppUsers->add(
            email: 'a@example.com',
            name: "O'Dog",
            picture: null,
        );
        $nameless = $sqlAppUsers->add(
            email: 'b@example.com',
            name: null,
            picture: null,
        );

        $this->assertSame(
            [['id' => $named, 'name' => "O'Dog"], ['id' => $nameless, 'name' => '(none)']],
            TestDatabase::rows(
                database: $postgresDatabase,
                sql: "SELECT id, coalesce(name, '(none)') AS name FROM app_user ORDER BY id",
            ),
        );
    }

    /**
     * No constraint of the app's own table refuses a picture, so a temporary table hides it.
     */
    public function test_a_change_that_the_database_refuses_is_an_error(): void
    {
        $postgresDatabase = TestDatabase::withEmptyTables();
        TestDatabase::execute(
            database: $postgresDatabase,
            sql: "CREATE TEMPORARY TABLE app_user AS SELECT 1 AS id, 'a.jpg' AS picture",
        );
        TestDatabase::execute(
            database: $postgresDatabase,
            sql: "ALTER TABLE app_user ADD CONSTRAINT app_user_refused CHECK (picture <> 'b.jpg')",
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('A user broke the constraint app_user_refused');

        new SqlAppUsers($postgresDatabase)->updatePicture(id: 1, picture: 'b.jpg');
    }

    public function test_a_new_user_whom_the_database_leaves_out_is_an_error(): void
    {
        $postgresDatabase = TestDatabase::withEmptyTables();
        TestDatabase::execute($postgresDatabase, 'CREATE TEMPORARY TABLE app_user (LIKE app_user)');
        TestDatabase::execute(
            database: $postgresDatabase,
            sql: "CREATE FUNCTION pg_temp.leave_out() RETURNS trigger LANGUAGE plpgsql AS 'BEGIN RETURN NULL; END'",
        );
        TestDatabase::execute(
            database: $postgresDatabase,
            sql: 'CREATE TRIGGER leave_out BEFORE INSERT ON app_user FOR EACH ROW EXECUTE FUNCTION pg_temp.leave_out()',
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('The new user has no ID');

        self::fail(
            'It gave ' . new SqlAppUsers($postgresDatabase)->add(
                email: 'a@example.com',
                name: null,
                picture: null,
            ),
        );
    }
}
