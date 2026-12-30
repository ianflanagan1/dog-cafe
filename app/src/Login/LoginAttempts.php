<?php

declare(strict_types=1);

namespace App\Login;

use App\Framework\Session\VisitorSession;
use IanFlanagan\PhpClock\Clock;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use IanFlanagan\PhpHttpServer\Cookie;
use IanFlanagan\PhpLog\Log;
use IanFlanagan\PhpLog\LogEvent;
use IanFlanagan\PhpLog\LogLevel;
use IanFlanagan\PhpRandomness\Randomness;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpSessions\Session;
use IanFlanagan\PhpValueCollections\ImmutableList;
use SensitiveParameter;

/**
 * The logins a visitor has begun and not finished, one for each login page they have open. Each is an entry of their
 * session: when it began and the page to return to, under the state that the provider is to send back.
 */
final readonly class LoginAttempts
{
    private const string PREFIX = 'login:';

    private const string FAILURE = 'loginFailure';

    private const int STATE_BYTES = 32;

    private const int MAX_ATTEMPTS = 10;

    public function __construct(
        private VisitorSession $visitorSession,
        private Randomness $randomness,
        private Clock $clock,
        private Log $log,
    ) {
    }

    /**
     * The state of a login to begin: random text that no other site can know, so that the provider's answer shows that
     * this visitor asked for it.
     */
    public function newState(): string
    {
        return bin2hex($this->randomness->bytes(self::STATE_BYTES));
    }

    /**
     * Begins the login with that state, which returns to the location, or to the home page without one or with one that
     * isn't a path on this site. Gives the cookie to send. Null when the browser's own is still right.
     *
     * @param ?string $location As Request gives it, already decoded
     */
    public function begin(#[SensitiveParameter] string $state, ?string $location): ?Cookie
    {
        $name = self::PREFIX . $state;
        $entry = $this->clock->now()->microsecondsSinceEpoch . ' ' . self::pageAt($location ?? '')->address;

        $result = $this->visitorSession->change(
            static fn (Session $session): Session => self::withoutTheOldest($session)->with($name, $entry),
        );

        return $result instanceof Failure
            ? $this->visitorSession->replace([$name => $entry])
            : null;
    }

    /**
     * The page to return to from the login with that state, which can't be finished again. Null when this visitor began no
     * such login.
     */
    public function finish(#[SensitiveParameter] string $state): ?SafeUrl
    {
        $entry = $this->visitorSession->take(self::PREFIX . $state);

        return $entry === null
            ? null
            : self::pageAt(explode(
                separator: ' ',
                string: $entry,
                limit: 2,
            )[1] ?? '');
    }

    /**
     * Keeps why a login failed, for the login page to say.
     */
    public function keepFailure(LoginProviderError $loginProviderError): void
    {
        $result = $this->visitorSession->change(
            static fn (Session $session): Session => $session->with(self::FAILURE, $loginProviderError->value),
        );

        if ($result instanceof Failure) {
            $this->log->record(LogEvent::of(
                level: LogLevel::Warning,
                message: "A visitor won't be told why their login failed",
                fields: ['error' => $result->error->name],
            ));
        }
    }

    /**
     * Why the last login failed, given once. Null when none has failed since.
     */
    public function takeFailure(): ?LoginProviderError
    {
        return LoginProviderError::tryFrom($this->visitorSession->take(self::FAILURE) ?? '');
    }

    /**
     * The session with room for one more attempt.
     */
    private static function withoutTheOldest(Session $session): Session
    {
        return ImmutableList::fromArray(array_keys($session->entries))
            ->mapNotNull(
                static fn (int|string $name): ?string => is_string($name) && str_starts_with($name, self::PREFIX) ? $name : null,
            )
            ->sortByDescending(static fn (string $name): int => (int) $session->entry($name))
            ->drop(self::MAX_ATTEMPTS - 1)
            ->fold(
                seed: $session,
                step: static fn (Session $shortened, string $name): Session => $shortened->without($name),
            );
    }

    private static function pageAt(string $location): SafeUrl
    {
        $result = SafeUrl::parseLocalPath($location);

        return $result instanceof Success ? $result->value : SafeUrl::fromLiteral('/');
    }
}
