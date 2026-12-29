<?php

declare(strict_types=1);

namespace App\Users;

use App\Framework\Support\StandardTypes;

/**
 * Everyone with an account.
 *
 * @phpstan-import-type PosInt from StandardTypes
 */
interface AppUsers
{
    /**
     * Throws RuntimeException when a user has the email address already.
     *
     * @param non-empty-string $email
     * @param ?non-empty-string $name
     * @param ?non-empty-string $picture The picture's filename
     * @return PosInt The new user's ID
     */
    public function add(string $email, ?string $name, ?string $picture): int;

    /**
     * The user, or null when nobody has the ID or their account was deleted.
     *
     * @param PosInt $id
     */
    public function findById(int $id): ?AppUser;

    /**
     * @param non-empty-string $email
     */
    public function findByEmail(string $email): ?AppUser;

    /**
     * Throws RuntimeException when no user has the ID.
     *
     * @param PosInt $id
     * @param ?non-empty-string $picture The picture's filename, or null to leave the user without one
     */
    public function updatePicture(int $id, ?string $picture): void;

    /**
     * Deletes the account, by forgetting whose it was.
     *
     * @param PosInt $id
     * @return bool Whether anyone has the ID
     */
    public function anonymise(int $id): bool;
}
