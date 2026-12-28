<?php

declare(strict_types=1);

namespace App\Framework\Session;

use App\Framework\Support\StandardTypes;

/**
 * @phpstan-import-type PosInt from StandardTypes
 *
 * @phpstan-type UserArray array{
 *      id: PosInt,
 *      picture: ?non-empty-string,
 * }
 */
final class Auth
{
    private const string SESSION_KEY = 'appUserId';

    private bool $resolved = false;

    /** @var ?UserArray The current user profile. Null means not logged in */
    private ?array $user = null;

    public function __construct(
        private readonly SessionInterface $session,
    ) {
    }

    public function isLoggedIn(): bool
    {
        return $this->id() !== null;
    }

    /**
     * @return ?PosInt
     */
    public function id(): ?int
    {
        return $this->user()['id'] ?? null;
    }

    /**
     * @return ?non-empty-string
     */
    public function picture(): ?string
    {
        return $this->user()['picture'] ?? null;
    }

    /**
     * Throws UnauthenticatedException when nobody is logged in.
     */
    public function guard(bool $redirect): void
    {
        if (!$this->isLoggedIn()) {
            throw new UnauthenticatedException($redirect);
        }
    }

    /**
     * @param PosInt $id
     * @param ?non-empty-string $picture
     */
    public function login(int $id, ?string $picture): void
    {
        $userArray = [
            'id' => $id,
            'picture' => $picture,
        ];

        $this->session->regenerate();
        $this->session->put(self::SESSION_KEY, $userArray);

        $this->user = $userArray;
        $this->resolved = true;
    }

    public function logout(): void
    {
        $this->session->destroy();

        $this->user = null;
        $this->resolved = true;
    }

    /**
     * The user a session holds, or null when what it holds is no user, so that nobody is logged in.
     *
     * @return ?UserArray
     */
    private static function parse(mixed $stored): ?array
    {
        if (!is_array($stored)) {
            return null;
        }

        $id = $stored['id'] ?? null;
        $picture = $stored['picture'] ?? null;

        if (!is_int($id) || $id < 1) {
            return null;
        }

        return [
            'id' => $id,
            'picture' => is_string($picture) && $picture !== ''
                ? $picture
                : null,
        ];
    }

    /**
     * @return ?UserArray
     */
    private function user(): ?array
    {
        if (!$this->resolved) {
            $this->user = self::parse($this->session->get(self::SESSION_KEY));
            $this->resolved = true;
        }

        return $this->user;
    }
}
