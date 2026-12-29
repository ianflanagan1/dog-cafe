<?php

declare(strict_types=1);

namespace App\Framework\Session;

use IanFlanagan\PhpClock\Clock;
use IanFlanagan\PhpHttpServer\WebRequest;
use IanFlanagan\PhpRandomness\Randomness;
use IanFlanagan\PhpSessions\SentSessionId;
use IanFlanagan\PhpSessions\SessionCookie;
use IanFlanagan\PhpSessions\Sessions;

/**
 * The visitors' sessions, each found by the cookie its request came with.
 */
final readonly class VisitorSessions
{
    public function __construct(
        private Sessions $sessions,
        private SessionCookie $sessionCookie,
        private Clock $clock,
        private Randomness $randomness,
    ) {
    }

    public function of(WebRequest $webRequest): VisitorSession
    {
        $text = $webRequest->cookies()->first($this->sessionCookie->name);

        return new VisitorSession(
            sessions: $this->sessions,
            sessionCookie: $this->sessionCookie,
            clock: $this->clock,
            randomness: $this->randomness,
            sentSessionId: $text === null ? null : SentSessionId::fromText($text),
        );
    }
}
