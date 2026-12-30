<?php

declare(strict_types=1);

namespace App\Framework\Session;

use Closure;
use IanFlanagan\PhpClock\Clock;
use IanFlanagan\PhpHttpServer\Cookie;
use IanFlanagan\PhpRandomness\Randomness;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpSessions\NewSessionId;
use IanFlanagan\PhpSessions\SentSessionId;
use IanFlanagan\PhpSessions\Session;
use IanFlanagan\PhpSessions\SessionCookie;
use IanFlanagan\PhpSessions\Sessions;
use IanFlanagan\PhpSessions\SessionSaveError;
use RuntimeException;
use SensitiveParameter;

/**
 * The session of the visitor whose request this is, who may have none. It is read when first needed, and each change is
 * stored at once.
 *
 * Only what a visitor does on purpose, such as opening the login page, may start one with replace(). A request that
 * the page makes by itself may come with an ID that a login has just replaced, and its new session would take the place
 * of the login's.
 */
final class VisitorSession
{
    private const int ATTEMPTS = 3;

    /** @var ?Cookie The cookie to send with the response. Null when the browser's own is still right. */
    public private(set) ?Cookie $cookie = null;

    private Session|NoSession|null $session = null;

    public function __construct(
        private readonly Sessions $sessions,
        private readonly SessionCookie $sessionCookie,
        private readonly Clock $clock,
        private readonly Randomness $randomness,
        private readonly ?SentSessionId $sentSessionId,
    ) {
    }

    public function current(): ?Session
    {
        $this->session ??= $this->find();

        return $this->session instanceof Session ? $this->session : null;
    }

    /**
     * Starts a session with these entries and a new ID, in place of any there is.
     *
     * @param non-empty-array<int|string, string> $entries
     */
    public function replace(#[SensitiveParameter] array $entries): void
    {
        $this->end();

        $newSessionId = NewSessionId::fromRandomBytes($this->randomness->bytes(NewSessionId::BYTES));
        $session = Session::start($newSessionId, $this->clock->now());

        foreach ($entries as $name => $entry) {
            $session = $session->with((string) $name, $entry);
        }

        $result = $this->store($session);

        if ($result instanceof Failure) {
            throw new RuntimeException("A new session wasn't saved: {$result->error->name}");
        }

        $this->cookie = $this->sessionCookie->holding($newSessionId);
    }

    /**
     * Stores the current session with a change. Fails when there is no session to change. When another request changed
     * the same entry, makes the change to what that request left.
     *
     * @param Closure(Session): Session $change
     * @return Success<null>|Failure<SessionSaveError>
     */
    public function change(Closure $change): Success|Failure
    {
        $error = SessionSaveError::Gone;

        for ($attempt = 1; $attempt <= self::ATTEMPTS; ++$attempt) {
            $session = $this->current();

            if (!$session instanceof Session) {
                return Failure::of(SessionSaveError::Gone);
            }

            $result = $this->store($change($session));

            if ($result instanceof Success) {
                return $result;
            }

            $error = $result->error;
            $this->session = null;
        }

        return Failure::of($error);
    }

    /**
     * The text under the name, which is taken out of the session. Null when there is none, or another request has just
     * taken it, so that only one request ever gets it.
     *
     * @param non-empty-string $name
     */
    public function take(string $name): ?string
    {
        $session = $this->current();
        $text = $session?->entry($name);

        return $session instanceof Session && $text !== null && $this->store($session->without($name)) instanceof Success
            ? $text
            : null;
    }

    /**
     * Deletes the session, if there is one, and has the browser delete its cookie. When another request has ended the
     * session already, the browser may have the cookie of a new one, which is left alone.
     */
    public function end(): void
    {
        if ($this->sentSessionId instanceof SentSessionId && $this->sessions->delete($this->sentSessionId)) {
            $this->cookie = $this->sessionCookie->deletion();
        }

        $this->session = NoSession::NoSession;
    }

    private function find(): Session|NoSession
    {
        return $this->sentSessionId instanceof SentSessionId
            ? $this->sessions->find($this->sentSessionId, $this->clock->now()) ?? NoSession::NoSession
            : NoSession::NoSession;
    }

    /**
     * @return Success<null>|Failure<SessionSaveError>
     */
    private function store(Session $session): Success|Failure
    {
        $result = $this->sessions->save($session, $this->clock->now());

        if ($result instanceof Failure) {
            return $result;
        }

        $this->session = $result->value;

        return Success::of(null);
    }
}
