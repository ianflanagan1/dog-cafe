<?php

declare(strict_types=1);

namespace Tests;

use ReflectionClass;

/**
 * Reads a class's private constants, for a test of what the constant decides.
 */
final readonly class PrivateConstant
{
    private function __construct()
    {
    }

    /**
     * @param class-string $class
     * @param non-empty-string $constant
     */
    public static function value(string $class, string $constant): mixed
    {
        return new ReflectionClass($class)->getConstant($constant);
    }
}
