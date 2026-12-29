<?php

declare(strict_types=1);

namespace App\Login;

use App\Framework\Session\VisitorSession;
use IanFlanagan\PhpClock\Clock;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use IanFlanagan\PhpLog\Log;
use IanFlanagan\PhpLog\LogEvent;
use IanFlanagan\PhpLog\LogLevel;
use IanFlanagan\PhpRandomness\Randomness;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpSessions\Session;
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
     * Begins a login that returns to the location, or to the home page without one or with one that isn't a path on this
     * site. Gives its state: random text that no other site can know, so that the provider's answer shows that this
     * visitor asked for it.
     *
     * @param ?string $location As Request gives it, already decoded
     */
    public function begin(?string $location): string
    {
        $state = bin2hex($this->randomness->bytes(self::STATE_BYTES));
        $name = self::PREFIX . $state;
        $entry = $this->clock->now()->microsecondsSinceEpoch . ' ' . self::pageAt($location ?? '')->address;

        $result = $this->visitorSession->change(
            static fn (Session $session): Session => self::withoutTheOldest($session)->with($name, $entry),
        );

        if ($result instanceof Failure) {
            $this->visitorSession->replace([$name => $entry]);
        }

        return $state;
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
        $begunAt = [];

        foreach ($session->entries as $name => $entry) {
            if (is_string($name) && str_starts_with($name, self::PREFIX)) {
                $begunAt[$name] = (int) $entry;
            }
        }

        arsort($begunAt, SORT_NUMERIC);
        $shortened = $session;

        foreach (array_slice(
            array: array_keys($begunAt),
            offset: self::MAX_ATTEMPTS - 1,
            length: null,
            preserve_keys: false,
        ) as $name) {
            $shortened = $shortened->without($name);
        }

        return $shortened;
    }

    private static function pageAt(string $location): SafeUrl
    {
        $result = SafeUrl::parseLocalPath($location);

        return $result instanceof Success ? $result->value : SafeUrl::fromLiteral('/');
    }
}
