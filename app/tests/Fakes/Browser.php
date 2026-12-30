<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Framework\Session\VisitorSession;
use IanFlanagan\PhpClock\FakeClock;
use IanFlanagan\PhpHttpServer\Cookie;
use IanFlanagan\PhpHttpServer\CookieTransport;
use IanFlanagan\PhpHttpServer\WebResponse;
use IanFlanagan\PhpRandomness\SystemRandomness;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpSessions\FakeSessions;
use IanFlanagan\PhpSessions\HostOnly;
use IanFlanagan\PhpSessions\SentSessionId;
use IanFlanagan\PhpSessions\SessionCookie;
use IanFlanagan\PhpSessions\SessionLifetimes;
use IanFlanagan\PhpSessions\Sessions;
use LogicException;

/**
 * A visitor's browser, which sends the session cookie it was last given, with the server's sessions
 */
final class Browser
{
    private string $sessionId = '';

    private function __construct(
        private readonly Sessions $sessions,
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
            ? self::withoutCookiesFor(new FakeSessions($result->value), $result->value)
            : throw new LogicException('Not lifetimes');
    }

    /**
     * One that has never been to the site, whose server keeps its sessions there.
     */
    public static function withoutCookiesFor(Sessions $sessions, SessionLifetimes $sessionLifetimes): self
    {
        return new self(
            sessions: $sessions,
            sessionCookie: SessionCookie::of(
                name: 'session',
                domain: HostOnly::HostOnly,
                transport: CookieTransport::HttpsOnly,
                lifetimes: $sessionLifetimes,
            ),
        );
    }

    /**
     * The session of a request that the browser sends now.
     */
    public function request(): VisitorSession
    {
        return new VisitorSession(
            sessions: $this->sessions,
            sessionCookie: $this->sessionCookie,
            clock: new FakeClock(Instants::utc('2026-01-09 14:30:00')),
            randomness: new SystemRandomness(),
            sentSessionId: $this->sessionId === '' ? null : SentSessionId::fromText($this->sessionId),
        );
    }

    /**
     * Takes in the session's cookie, if a response sets it.
     */
    public function receive(?Cookie $cookie): void
    {
        if ($cookie instanceof Cookie) {
            $this->keep($cookie->text);
        }
    }

    /**
     * Takes in a response, with the session's cookie if it sets it.
     */
    public function receiveResponse(WebResponse $webResponse): void
    {
        foreach ($webResponse->headers->items as $item) {
            if ($item->name === 'set-cookie' && str_starts_with($item->value, 'session=')) {
                $this->keep($item->value);
            }
        }
    }

    private function keep(string $setCookie): void
    {
        $this->sessionId = explode(
            separator: '=',
            string: explode(
                separator: ';',
                string: $setCookie,
                limit: 2,
            )[0],
            limit: 2,
        )[1] ?? '';
    }
}
