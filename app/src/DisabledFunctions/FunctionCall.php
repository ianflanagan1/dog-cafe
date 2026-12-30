<?php

declare(strict_types=1);

namespace App\DisabledFunctions;

use IanFlanagan\PhpResultType\Value;

/**
 * A call in a package's code to one of PHP's own functions, whose name is in lower case.
 */
final readonly class FunctionCall implements Value
{
    private function __construct(public string $package, public string $function, public string $file, public int $line)
    {
    }

    public static function of(string $package, string $function, string $file, int $line): self
    {
        return new self(
            package: $package,
            function: $function,
            file: $file,
            line: $line,
        );
    }
}
