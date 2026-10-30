<?php

declare(strict_types=1);

namespace Tests\Fixtures\Validation;

final readonly class CallbackClass
{
    public function __construct(public int $property)
    {
    }

    public static function fromString(string $input): self
    {
        return new self((int) $input);
    }
}
