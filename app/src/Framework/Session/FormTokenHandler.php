<?php

declare(strict_types=1);

namespace App\Framework\Session;

use IanFlanagan\PhpRandomness\Randomness;
use LogicException;
use SensitiveParameter;

final readonly class FormTokenHandler
{
    private const int MAX_TOKENS = 10;

    private const int TOKEN_BYTES = 32;

    private const string SESSION_PREFIX = 'formToken-';

    public function __construct(
        private SessionListManager $sessionListManager,
        private Randomness $randomness,
    ) {
    }

    /**
     * @param non-empty-string $key
     * @param ?non-empty-string $token
     */
    public function isValidToken(string $key, #[SensitiveParameter] ?string $token): bool
    {
        if ($token === null) {
            return false;
        }

        return $this->sessionListManager->consumeValue(self::SESSION_PREFIX . $key, $token);
    }

    /**
     * A new token, in lower-case hexadecimal.
     *
     * @param non-empty-string $key
     * @return non-empty-string
     */
    public function createToken(string $key): string
    {
        $token = bin2hex($this->randomness->bytes(self::TOKEN_BYTES));

        if ($token === '') {
            throw new LogicException('Randomness gave no bytes for a token');
        }

        $this->sessionListManager->addValue(
            key: self::SESSION_PREFIX . $key,
            value: $token,
            max: self::MAX_TOKENS,
        );

        return $token;
    }
}
