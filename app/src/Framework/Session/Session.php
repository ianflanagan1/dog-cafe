<?php

declare(strict_types=1);

namespace App\Framework\Session;

use Override;
use SensitiveParameter;

final class Session implements SessionInterface
{
    private SessionStage $sessionStage = SessionStage::Unused;

    /**
     * Lightweight wrapper around PHP sessions with Redis as the backend.
     *
     * The session starts on first use and is locked from then until close(), so concurrent requests from the same
     * user queue behind it. Close as soon as no more writes are needed; close() can be called any number of times.
     *
     * @param array<string, mixed> $startOptions session.* directives without the prefix, passed to session_start(). Any left out fall back to php.ini
     */
    public function __construct(
        #[SensitiveParameter] private readonly array $startOptions,
        private readonly CookieSenderInterface $cookieSender,
    ) {
    }

    /**
     * The app's session directives, with sessions stored in Redis whatever they say
     *
     * @param array{
     *      host: string,
     *      port: int,
     *      password: string
     * } $redisConfig
     * @param array<string, scalar> $options session.* directives without the prefix (config/session.php)
     * @return array<string, mixed>
     */
    public static function redisStartOptions(#[SensitiveParameter] array $redisConfig, array $options): array
    {
        return [
            ...$options,
            'save_handler'  => 'redis',
            'save_path'     => 'tcp://' . $redisConfig['host'] . ':' . $redisConfig['port'] . '?auth=' . $redisConfig['password'] . '&timeout=2.5',
        ];
    }

    #[Override]
    public function put(string $key, mixed $value): void
    {
        $this->startForWriting();
        $_SESSION[$key] = $value;
    }

    #[Override]
    public function get(string $key): mixed
    {
        $this->startForReading();

        return $this->has($key)
            ? $_SESSION[$key]
            : null;
    }

    #[Override]
    public function close(): void
    {
        if ($this->isActive()) {
            session_write_close();
        }

        $this->sessionStage = match ($this->sessionStage) {
            SessionStage::Unused, SessionStage::ClosedUnread => SessionStage::ClosedUnread,
            SessionStage::Open, SessionStage::Closed => SessionStage::Closed,
        };
    }

    #[Override]
    public function regenerate(): void
    {
        $this->startForWriting();

        if (!session_regenerate_id(delete_old_session: true)) {
            throw new SessionException('Unable to regenerate the session id');
        }
    }

    #[Override]
    public function destroy(): void
    {
        $this->startForWriting();

        $name = session_name();
        $parameters = session_get_cookie_params();

        $_SESSION = [];
        session_destroy();
        $this->sessionStage = SessionStage::Closed;

        if ($name !== false) {
            $this->cookieSender->send(
                name: $name,
                value: '',
                options: [
                    'expires'   => 1,
                    'path'      => $parameters['path'],
                    'domain'    => $parameters['domain'],
                    'secure'    => $parameters['secure'],
                    'httponly'  => $parameters['httponly'],
                    'samesite'  => $parameters['samesite'],
                ],
            );
        }
    }

    private function isActive(): bool
    {
        return session_status() === PHP_SESSION_ACTIVE;
    }

    private function has(string $key): bool
    {
        $this->startForReading();

        return array_key_exists($key, $_SESSION);
    }

    /**
     * @param array<string, mixed> $startOptions
     */
    private function start(array $startOptions): void
    {
        if ($this->isActive()) {
            throw new SessionException('Session has already been started');
        }

        if (headers_sent($fileName, $line)) {
            throw new SessionException('Headers have already sent by ' . $fileName . ':' . $line);
        }

        // The lock is what stops concurrent requests overwriting each other's changes. session_start() can't enable it, so php.ini must
        if (($startOptions['save_handler'] ?? null) === 'redis' && !filter_var(
            ini_get('redis.session.locking_enabled'),
            FILTER_VALIDATE_BOOL,
        )) {
            throw new SessionException('redis.session.locking_enabled must be on in php.ini');
        }

        if (!session_start($startOptions)) {
            throw new SessionException('Unable to start the session');
        }
    }

    /**
     * Once closed, a session that was never started is read without taking the lock
     */
    private function startForReading(): void
    {
        if ($this->sessionStage === SessionStage::Unused) {
            $this->start($this->startOptions);
            $this->sessionStage = SessionStage::Open;
        }

        if ($this->sessionStage === SessionStage::ClosedUnread) {
            $this->start([...$this->startOptions, 'read_and_close' => true]);
            $this->sessionStage = SessionStage::Closed;
        }
    }

    private function startForWriting(): void
    {
        if ($this->sessionStage === SessionStage::ClosedUnread || $this->sessionStage === SessionStage::Closed) {
            throw new SessionException('The session has been closed, so changes would not be saved');
        }

        $this->startForReading();
    }
}
