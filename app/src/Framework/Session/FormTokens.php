<?php

declare(strict_types=1);

namespace App\Framework\Session;

use IanFlanagan\PhpSessions\Session;
use SensitiveParameter;

/**
 * What the forms of a visitor's pages hold, to show that a form came from one of those pages and not from another site.
 */
final readonly class FormTokens
{
    public function __construct(private VisitorSession $visitorSession)
    {
    }

    /**
     * The token for the forms of the page being made. Empty for a visitor without a session, whose forms need none.
     */
    public function forPage(): string
    {
        $session = $this->visitorSession->current();

        return $session instanceof Session ? $session->formToken->text : '';
    }

    /**
     * Whether a form with that token may be acted on. One from a visitor without a session always may, since another
     * site that sent it could do nothing in their name.
     */
    public function accept(#[SensitiveParameter] ?string $token): bool
    {
        $session = $this->visitorSession->current();

        return !$session instanceof Session || $session->formToken->matches($token ?? '');
    }
}
