<?php

declare(strict_types=1);

namespace App\Input;

/**
 * Numbers read from the text of a request's fields.
 */
final readonly class InputNumber
{
    private function __construct()
    {
    }

    /**
     * The whole number that the text is. Null when it is none, or one too large for an integer.
     */
    public static function whole(string $text): ?int
    {
        $number = filter_var(
            value: $text,
            filter: FILTER_VALIDATE_INT,
            options: FILTER_NULL_ON_FAILURE,
        );

        return is_int($number) ? $number : null;
    }

    /**
     * The number that the text is. Null when it is none.
     */
    public static function decimal(string $text): ?float
    {
        $number = filter_var(
            value: $text,
            filter: FILTER_VALIDATE_FLOAT,
            options: FILTER_NULL_ON_FAILURE,
        );

        return is_float($number) ? $number : null;
    }
}
