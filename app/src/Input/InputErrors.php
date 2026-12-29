<?php

declare(strict_types=1);

namespace App\Input;

use App\Framework\Errors\Error;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\ResultErrorInterface;
use IanFlanagan\PhpResultType\Success;

/**
 * Everything wrong with what a request gave.
 */
final readonly class InputErrors implements ResultErrorInterface
{
    /**
     * @param list<Error> $errors
     */
    private function __construct(public array $errors)
    {
    }

    /**
     * The errors of those results that are failures.
     *
     * @param list<Success<string|int|float>|Failure<Error>> $results
     */
    public static function among(array $results): self
    {
        $errors = [];

        foreach ($results as $result) {
            if ($result instanceof Failure) {
                $errors[] = $result->error;
            }
        }

        return new self($errors);
    }
}
