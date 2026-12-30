<?php

declare(strict_types=1);

namespace App\Framework\Support;

use LogicException;

/**
 * JSON of values this program makes, which only a bug makes impossible to write.
 */
final readonly class Json
{
    private function __construct()
    {
    }

    /**
     * The value as JSON. Throws LogicException for one that has none, such as text that isn't UTF-8.
     */
    public static function of(mixed $value): string
    {
        $json = json_encode(value: $value, flags: 0);

        return $json === false
            ? throw new LogicException('No JSON for the value: ' . json_last_error_msg())
            : $json;
    }
}
