<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Framework\Database\Database;
use App\Framework\Database\GenericRepository;
use App\Framework\Database\SqlWhere;
use App\Framework\Support\StandardTypes;
use App\Models\AppUser;
use RuntimeException;

/**
 * @phpstan-import-type PosInt from StandardTypes
 *
 * @phpstan-import-type AppUserArray from AppUser
 */

final readonly class AppUserRepository
{
    public function __construct(
        private Database $database,
        private GenericRepository $genericRepository,
    ) {
    }

    /**
     * @param non-empty-string $email
     * @param ?non-empty-string $name
     * @param ?non-empty-string $picture
     * @return PosInt
     */
    public function save(string $email, ?string $name, ?string $picture): int
    {
        return $this->database->insert(
            sql: 'INSERT INTO ' . AppUser::TABLE . ' (email, name, picture, created_at) VALUES
            (?, ?, ?, NOW())',
            values: [
                $email,
                $name,
                $picture,
            ],
        );
    }

    /**
     * @param PosInt $id
     */
    public function findById(int $id): ?AppUser
    {
        /** @var ?AppUserArray */
        $res = $this->genericRepository->findRowWithSqlWhere(
            columns: 'id, picture',
            table: AppUser::TABLE,
            sqlWhere: new SqlWhere(
                statements: ['active = true', 'id = ?'],
                parameters: [$id],
            ),
        );

        return $res === null
            ? null
            : AppUser::fromArray($res);
    }

    /**
     * @param non-empty-string $email
     */
    public function findByEmail(string $email): ?AppUser
    {
        /** @var ?AppUserArray */
        $res = $this->genericRepository->findRowWithSqlWhere(
            columns: 'id, picture',
            table: AppUser::TABLE,
            sqlWhere: new SqlWhere(
                statements: ['active = true', 'email = ?'],
                parameters: [$email],
            ),
        );

        return $res === null
            ? null
            : AppUser::fromArray($res);
    }

    /**
     * Throws RuntimeException when no user has the id.
     *
     * @param PosInt $id
     * @param ?non-empty-string $picture
     */
    public function updatePicture(int $id, ?string $picture): void
    {
        $rows = $this->database->action(
            sql: 'UPDATE ' . AppUser::TABLE . ' SET
            picture = ?
            WHERE id = ?',
            values: [
                $picture,
                $id,
            ],
        );

        if ($rows === 0) {
            throw new RuntimeException("No user {$id} to give a picture");
        }
    }

    /**
     * @param PosInt $id
     */
    public function anonymise(int $id): bool
    {
        $rows = $this->database->action(
            sql: 'UPDATE ' . AppUser::TABLE . ' SET
            email = ?,
            name = ?,
            picture = ?,
            active = false
            WHERE id = ?',
            values: [
                null,
                null,
                null,
                $id,
            ],
        );

        return $rows > 0;
    }
}
