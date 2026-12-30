<?php

declare(strict_types=1);

namespace App\Framework\Support;

use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\ResultErrorInterface;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpResultType\Value;
use LogicException;
use UnitEnum;

/**
 * Results that only a bug makes a failure, such as that of parsing what this program's own code writes out.
 */
final readonly class KnownGood
{
    private function __construct()
    {
    }

    /**
     * The value that the result holds. Throws LogicException when it holds an error, so never pass a result that
     * anything outside the program decides.
     *
     * @template T of Value|UnitEnum|array<array-key, mixed>|string|int|float|bool|null
     *
     * @param Success<T>|Failure<ResultErrorInterface&UnitEnum> $result
     * @return T
     */
    public static function value(Success|Failure $result): Value|UnitEnum|array|string|int|float|bool|null
    {
        return $result instanceof Success
            ? $result->value
            : throw new LogicException(
                'A value of our own is not valid: ' . $result->error::class . "::{$result->error->name}",
            );
    }
}
