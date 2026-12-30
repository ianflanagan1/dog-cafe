<?php

declare(strict_types=1);

namespace App\Framework\Session;

use App\Framework\Support\StandardTypes;
use App\Framework\Support\Str;
use IanFlanagan\PhpHttpServer\Cookie;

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
     * Gives the visitor a new session, and the cookie of it to send, so that an ID known before is worthless, and nothing of another user of the
     * browser is left.
     *
     * @param PosInt $id
     * @param ?non-empty-string $picture
     */
    public function login(int $id, ?string $picture): Cookie
    {
        return $this->visitorSession->replace([self::USER => (string) $id, self::PICTURE => $picture ?? '']);
    }

    /**
     * Ends the visitor's session, and gives the cookie to send. Null when they had none.
     */
    public function logout(): ?Cookie
    {
        return $this->visitorSession->end();
    }
}
