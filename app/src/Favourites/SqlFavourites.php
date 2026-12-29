<?php

declare(strict_types=1);

namespace App\Favourites;

use App\Framework\Database\Columns;
use IanFlanagan\PhpDatabase\PostgresDatabase;
use IanFlanagan\PhpDatabase\Row;
use IanFlanagan\PhpDatabase\Statement;
use IanFlanagan\PhpResultType\Failure;
use Override;
use RuntimeException;

final readonly class SqlFavourites implements Favourites
{
    public function __construct(private PostgresDatabase $postgresDatabase)
    {
    }

    #[Override]
    public function add(int $appUserId, int $venueId, string $venueExtId): void
    {
        $result = $this->postgresDatabase->execute(Statement::of(
            sql: 'INSERT INTO favourite (app_user_id, venue_id, venue_ext_id, created_at)
                VALUES (:user, :venue, :extId, NOW())',
            parameters: ['user' => $appUserId, 'venue' => $venueId, 'extId' => $venueExtId],
        ));

        if ($result instanceof Failure) {
            throw new RuntimeException("A favourite broke the constraint {$result->error->constraint}");
        }
    }

    #[Override]
    public function remove(int $appUserId, int $venueId): bool
    {
        $result = $this->postgresDatabase->execute(Statement::of(
            sql: 'UPDATE favourite SET active = false WHERE active AND app_user_id = :user AND venue_id = :venue',
            parameters: ['user' => $appUserId, 'venue' => $venueId],
        ));

        return $result instanceof Failure
            ? throw new RuntimeException("A favourite broke the constraint {$result->error->constraint}")
            : $result->value > 0;
    }

    #[Override]
    public function venueIdsOf(int $appUserId): array
    {
        $result = $this->postgresDatabase->query(Statement::of(
            sql: 'SELECT venue_id FROM favourite WHERE active AND app_user_id = :user ORDER BY id',
            parameters: ['user' => $appUserId],
        ));

        return $result instanceof Failure
            ? throw new RuntimeException("A favourite broke the constraint {$result->error->constraint}")
            : array_map(
                callback: static fn (Row $row): int => Columns::id($row, 'venue_id'),
                array: $result->value,
            );
    }
}
