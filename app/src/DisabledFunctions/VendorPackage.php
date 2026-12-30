<?php

declare(strict_types=1);

namespace App\DisabledFunctions;

use IanFlanagan\PhpResultType\Value;
use IanFlanagan\PhpValueCollections\ImmutableList;

/**
 * A package that production has, with the directories at its top that never ship.
 */
final readonly class VendorPackage implements Value
{
    /**
     * @param ImmutableList<string> $unshipped
     */
    private function __construct(public string $name, public ImmutableList $unshipped)
    {
    }

    /**
     * @param ImmutableList<string> $unshipped
     */
    public static function of(string $name, ImmutableList $unshipped): self
    {
        return new self($name, $unshipped);
    }
}
