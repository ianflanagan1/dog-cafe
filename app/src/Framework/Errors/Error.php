<?php

declare(strict_types=1);

namespace App\Framework\Errors;

use IanFlanagan\PhpResultType\ResultErrorInterface;

/**
 * An error to show a user, with a code that a program can tell it by.
 */
final readonly class Error implements ResultErrorInterface
{
    private function __construct(
        public ErrorCode $code,
        public string $message,
    ) {
    }

    /**
     * The error with its code's message, each `:name` in it replaced by that placeholder's text.
     *
     * @param array<string, scalar> $placeholders
     */
    public static function of(ErrorCode $code, array $placeholders): self
    {
        return new self($code, $code->message($placeholders));
    }

    /**
     * The error as the API's JSON has it.
     *
     * @return array{code: int, message: string}
     */
    public function toArray(): array
    {
        return [
            'code' => $this->code->value,
            'message' => $this->message,
        ];
    }
}
