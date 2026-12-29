<?php

declare(strict_types=1);

namespace App\Users;

use App\Framework\Database\Columns;
use App\Framework\Support\StandardTypes;
use IanFlanagan\PhpDatabase\PostgresDatabase;
use IanFlanagan\PhpDatabase\Row;
use IanFlanagan\PhpDatabase\SqlNull;
use IanFlanagan\PhpDatabase\Statement;
use IanFlanagan\PhpResultType\Failure;
use Override;
use RuntimeException;

/**
 * @phpstan-import-type PosInt from StandardTypes
 */
final readonly class SqlAppUsers implements AppUsers
{
    public function __construct(private PostgresDatabase $postgresDatabase)
    {
    }

    #[Override]
    public function add(string $email, ?string $name, ?string $picture): int
    {
        $row = $this->first(Statement::of(
            sql: 'INSERT INTO app_user (email, name, picture, created_at)
                VALUES (:email, :name, :picture, NOW())
                RETURNING id',
            parameters: ['email' => $email, 'name' => $name ?? SqlNull::Null, 'picture' => $picture ?? SqlNull::Null],
        ));

        return $row instanceof Row
            ? Columns::id($row, 'id')
            : throw new RuntimeException('The new user has no ID');
    }

    #[Override]
    public function findById(int $id): ?AppUser
    {
        return $this->user(Statement::of('SELECT id, picture FROM app_user WHERE active AND id = :id', ['id' => $id]));
    }

    #[Override]
    public function findByEmail(string $email): ?AppUser
    {
        return $this->user(Statement::of(
            sql: 'SELECT id, picture FROM app_user WHERE active AND email = :email',
            parameters: ['email' => $email],
        ));
    }

    #[Override]
    public function updatePicture(int $id, ?string $picture): void
    {
        $count = $this->change(Statement::of(
            sql: 'UPDATE app_user SET picture = :picture WHERE id = :id',
            parameters: ['picture' => $picture ?? SqlNull::Null, 'id' => $id],
        ));

        if ($count === 0) {
            throw new RuntimeException("No user {$id} to give a picture");
        }
    }

    #[Override]
    public function anonymise(int $id): bool
    {
        return $this->change(Statement::of(
            sql: 'UPDATE app_user SET email = NULL, name = NULL, picture = NULL, active = false WHERE id = :id',
            parameters: ['id' => $id],
        )) > 0;
    }

    private function user(Statement $statement): ?AppUser
    {
        $row = $this->first($statement);

        return $row instanceof Row
            ? AppUser::of(
                id: Columns::id($row, 'id'),
                picture: Columns::textOrNull($row, 'picture') ?? NoPicture::Saved,
            )
            : null;
    }

    private function first(Statement $statement): ?Row
    {
        $result = $this->postgresDatabase->query($statement);

        return $result instanceof Failure
            ? throw new RuntimeException("A user broke the constraint {$result->error->constraint}")
            : $result->value[0] ?? null;
    }

    private function change(Statement $statement): int
    {
        $result = $this->postgresDatabase->execute($statement);

        return $result instanceof Failure
            ? throw new RuntimeException("A user broke the constraint {$result->error->constraint}")
            : $result->value;
    }
}
