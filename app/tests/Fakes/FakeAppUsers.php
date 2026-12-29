<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Users\AppUser;
use App\Users\AppUsers;
use App\Users\NoPicture;
use Override;
use RuntimeException;

/**
 * Users held in memory, by ID.
 */
final class FakeAppUsers implements AppUsers
{
    /** @var array<int<1, max>, non-empty-string|null> The email address of each, or null once anonymised */
    private array $emails = [];

    /** @var array<int<1, max>, non-empty-string|null> */
    private array $pictures = [];

    #[Override]
    public function add(string $email, ?string $name, ?string $picture): int
    {
        if (in_array(
            needle: $email,
            haystack: $this->emails,
            strict: true,
        )) {
            throw new RuntimeException('A user broke the constraint app_user_email_key');
        }

        $id = count($this->emails) + 1;
        $this->emails[$id] = $email;
        $this->pictures[$id] = $picture;

        return $id;
    }

    #[Override]
    public function findById(int $id): ?AppUser
    {
        return isset($this->emails[$id])
            ? AppUser::of($id, $this->pictures[$id] ?? NoPicture::Saved)
            : null;
    }

    #[Override]
    public function findByEmail(string $email): ?AppUser
    {
        $id = array_search(
            needle: $email,
            haystack: $this->emails,
            strict: true,
        );

        return $id === false
            ? null
            : $this->findById($id);
    }

    #[Override]
    public function updatePicture(int $id, ?string $picture): void
    {
        if (!array_key_exists($id, $this->emails)) {
            throw new RuntimeException("No user {$id} to give a picture");
        }

        $this->pictures[$id] = $picture;
    }

    #[Override]
    public function anonymise(int $id): bool
    {
        if (!array_key_exists($id, $this->emails)) {
            return false;
        }

        $this->emails[$id] = null;
        $this->pictures[$id] = null;

        return true;
    }
}
