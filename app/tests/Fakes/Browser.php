<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Framework\Session\VisitorSession;
use IanFlanagan\PhpClock\FakeClock;
use IanFlanagan\PhpHttpServer\Cookie;
use IanFlanagan\PhpHttpServer\CookieTransport;
use IanFlanagan\PhpRandomness\SystemRandomness;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpSessions\FakeSessions;
use IanFlanagan\PhpSessions\HostOnly;
use IanFlanagan\PhpSessions\SentSessionId;
use IanFlanagan\PhpSessions\SessionCookie;
use IanFlanagan\PhpSessions\SessionLifetimes;
use LogicException;

/**
 * A visitor's browser, which sends the session cookie it was last given, with the server's sessions
 */
final class Browser
{
    private string $sessionId = '';

    private function __construct(
        private readonly FakeSessions $fakeSessions,
        private readonly SessionCookie $sessionCookie,
    ) {
    }

    /**
     * One that has never been to the site.
     */
    public static function withoutCookies(): self
    {
        $result = SessionLifetimes::parse(idleSeconds: 3600, longestSeconds: 3600);

        return $result instanceof Success
            ? new self(
                fakeSessions: new FakeSessions($result->value),
                sessionCookie: SessionCookie::of(
                    name: 'session',
                    domain: HostOnly::HostOnly,
                    transport: CookieTransport::HttpsOnly,
                    lifetimes: $result->value,
                ),
            )
            : throw new LogicException('Not lifetimes');
    }

    /**
     * The session of a request that the browser sends now.
     */
    public function request(): VisitorSession
    {
        return new VisitorSession(
            sessions: $this->fakeSessions,
            sessionCookie: $this->sessionCookie,
            clock: new FakeClock(Instants::utc('2026-01-09 14:30:00')),
            randomness: new SystemRandomness(),
            sentSessionId: $this->sessionId === '' ? null : SentSessionId::fromText($this->sessionId),
        );
    }

    /**
     * Takes in the response to a request, with any cookie it sets.
     */
    public function receive(VisitorSession $visitorSession): void
    {
        $cookie = $visitorSession->cookie;

        if ($cookie instanceof Cookie) {
            $this->sessionId = explode(
                separator: '=',
                string: explode(
                    separator: ';',
                    string: $cookie->text,
                    limit: 2,
                )[0],
                limit: 2,
            )[1] ?? '';
        }
    }
}
