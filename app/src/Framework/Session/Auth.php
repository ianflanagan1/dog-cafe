<?php

declare(strict_types=1);

namespace App\Framework\Session;

use App\Framework\Support\StandardTypes;
use App\Framework\Support\Str;

/**
 * @phpstan-import-type PosInt from StandardTypes
 */
final readonly class Auth
{
    private const string USER = 'user';

    private const string PICTURE = 'picture';

    public function __construct(
        private VisitorSession $visitorSession,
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
        $text = $this->visitorSession->current()?->entry(self::USER) ?? '';
        $id = ctype_digit($text) ? (int) $text : 0;

        return $id > 0 ? $id : null;
    }

    /**
     * @return ?non-empty-string
     */
    public function picture(): ?string
    {
        return Str::nullIfEmpty($this->visitorSession->current()?->entry(self::PICTURE) ?? '');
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
     * Gives the visitor a new session, so that an ID known before is worthless, and nothing of another user of the
     * browser is left.
     *
     * @param PosInt $id
     * @param ?non-empty-string $picture
     */
    public function login(int $id, ?string $picture): void
    {
        $this->visitorSession->replace([self::USER => (string) $id, self::PICTURE => $picture ?? '']);
    }

    public function logout(): void
    {
        $this->visitorSession->end();
    }
}
