<?php

declare(strict_types=1);

namespace Tests\Traits;

use ReflectionClass;

trait ConstantAccessTrait
{
    /**
     * @param  class-string  $class
     * @param  non-empty-string|list<non-empty-string>  $const
     */
    protected static function getConstantValue(string $class, string|array $const): mixed
    {
        $reflectionClass = new ReflectionClass($class);

        if (is_string($const)) {
            return $reflectionClass->getConstant($const);
        }

        $array = [];

        foreach ($const as $c) {
            $array[] = $reflectionClass->getConstant($c);
        }

        return $array;
    }
}
