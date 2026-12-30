<?php

declare(strict_types=1);

namespace App\Input;

use App\Framework\Errors\Error;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\ResultErrorInterface;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpValueCollections\ImmutableList;

/**
 * Everything wrong with what a request gave.
 */
final readonly class InputErrors implements ResultErrorInterface
{
    /**
     * @param ImmutableList<Error> $errors
     */
    private function __construct(public ImmutableList $errors)
    {
    }

    /**
     * The errors of those results that are failures.
     *
     * @param ImmutableList<Success<string|int|float>|Failure<Error>> $results
     */
    public static function among(ImmutableList $results): self
    {
        return new self($results->mapNotNull(
            static fn (Success|Failure $result): ?Error => $result instanceof Failure ? $result->error : null,
        ));
    }
}
