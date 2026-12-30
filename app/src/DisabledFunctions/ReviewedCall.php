<?php

declare(strict_types=1);

namespace App\DisabledFunctions;

use IanFlanagan\PhpResultType\Value;

/**
 * A disabled function that a package may call, since the app never runs that code.
 */
final readonly class ReviewedCall implements Value
{
    private function __construct(public string $package, public string $function)
    {
    }

    public static function of(string $package, string $function): self
    {
        return new self($package, $function);
    }
}
