<?php

declare(strict_types=1);

namespace Tests\Fixtures\Validation;

final class CallbackClass
{
    public function __construct(public readonly int $property)
    {
    }

    public static function fromString(string $input): self
    {
        return new self((int) $input);
    }
}
