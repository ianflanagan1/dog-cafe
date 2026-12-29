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
final readonly class Auth
{
    private const string SESSION_KEY = 'appUserId';

    public function __construct(
        private SessionInterface $session,
    ) {
    }

    public function loginState(): LoginState
    {
        return $this->id() === null
            ? LoginState::LoggedOut
            : LoginState::LoggedIn;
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
    public function guard(VisitorResponse $visitorResponse): void
    {
        if ($this->loginState() === LoginState::LoggedOut) {
            throw new UnauthenticatedException($visitorResponse);
        }
    }

    /**
     * The ID of the user who is logged in. Throws UnauthenticatedException when nobody is.
     *
     * @return PosInt
     */
    public function guardedId(VisitorResponse $visitorResponse): int
    {
        return $this->id() ?? throw new UnauthenticatedException($visitorResponse);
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
    }

    public function logout(): void
    {
        $this->session->destroy();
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
        return self::parse($this->session->get(self::SESSION_KEY));
    }
}
