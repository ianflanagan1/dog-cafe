<?php

declare(strict_types=1);

namespace App\Venues;

/**
 * What an address or a request names a venue by.
 */
final readonly class VenueReference
{
    private const int EXT_ID_LENGTH = 22;

    private function __construct()
    {
    }

    /**
     * @phpstan-assert-if-true =non-empty-string $value
     */
    public static function mightBeExtId(string $value): bool
    {
        return strlen($value) === self::EXT_ID_LENGTH && ctype_alnum($value);
    }

    /**
     * @phpstan-assert-if-true =non-empty-string $value
     */
    public static function mightBeHumanUrl(string $value): bool
    {
        return preg_match('/^[a-zA-Z0-9-]+\z/', $value) === 1;
    }
}
