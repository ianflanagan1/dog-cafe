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
 * The session of the visitor whose request this is, who may have none. It is read each time it is asked for, and each
 * change is stored at once.
 *
 * Only what a visitor does on purpose, such as opening the login page, may start one with replace(). A request that
 * the page makes by itself may come with an ID that a login has just replaced, and its new session would take the place
 * of the login's.
 */
final readonly class VisitorSession
{
    private const int ATTEMPTS = 3;

    public function __construct(
        private Sessions $sessions,
        private SessionCookie $sessionCookie,
        private Clock $clock,
        private Randomness $randomness,
        private ?SentSessionId $sentSessionId,
    ) {
    }

    /**
     * The session that the request came with. Null when there is none, and once it is replaced or ended.
     */
    public function current(): ?Session
    {
        return $this->sentSessionId instanceof SentSessionId
            ? $this->sessions->find($this->sentSessionId, $this->clock->now())
            : null;
    }

    /**
     * Starts a session with these entries and a new ID, in place of any there is, and gives the cookie to send with the
     * response. Only a later request finds it.
     *
     * @param non-empty-array<int|string, string> $entries
     */
    public function replace(#[SensitiveParameter] array $entries): Cookie
    {
        $newSessionId = NewSessionId::fromRandomBytes($this->randomness->bytes(NewSessionId::BYTES));
        $now = $this->clock->now();
        $result = $this->change(
            static fn (Session $session): Session => self::holding(
                session: $session->renewed($newSessionId, $now),
                entries: $entries,
            ),
        );

        if ($result instanceof Failure && $result->error === SessionSaveError::Gone) {
            $result = $this->store(self::holding(
                session: Session::start($newSessionId, $now),
                entries: $entries,
            ));
        }

        return $result instanceof Success
            ? $this->sessionCookie->holding($newSessionId)
            : throw new RuntimeException("A new session wasn't saved: {$result->error->name}");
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

        if (!$session instanceof Session) {
            return null;
        }

        $text = $session->entry($name);

        return $text !== null && $this->store($session->without($name)) instanceof Success
            ? $text
            : null;
    }

    /**
     * Deletes the session, and gives the cookie that has the browser delete its own. Null when there was no session: if
     * another request has just ended it, the browser may have the cookie of a new one, which is to be left alone.
     */
    public function end(): ?Cookie
    {
        return $this->sentSessionId instanceof SentSessionId && $this->sessions->delete($this->sentSessionId)
            ? $this->sessionCookie->deletion()
            : null;
    }

    /**
     * The session with these entries and no others.
     *
     * @param non-empty-array<int|string, string> $entries
     */
    private static function holding(Session $session, #[SensitiveParameter] array $entries): Session
    {
        $holding = $session;

        foreach (array_keys($session->entries) as $name) {
            $holding = $holding->without((string) $name);
        }

        foreach ($entries as $name => $entry) {
            $holding = $holding->with((string) $name, $entry);
        }

        return $holding;
    }

    /**
     * @return Success<null>|Failure<SessionSaveError>
     */
    private function store(Session $session): Success|Failure
    {
        $result = $this->sessions->save($session, $this->clock->now());

        return $result instanceof Failure ? $result : Success::of(null);
    }
}
