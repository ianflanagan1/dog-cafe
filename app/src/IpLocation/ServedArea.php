<?php

declare(strict_types=1);

namespace App\IpLocation;

/**
 * The countries whose towns the site has.
 */
final readonly class ServedArea
{
    private function __construct()
    {
    }

    /**
     * Whether the country is one of them.
     *
     * NOTE: When expanding the served area, consider if usage of Geo::getDistanceForOrdinalRanking() is still practical
     */
    public static function includes(string $countryCode): bool
    {
        return in_array(
            needle: $countryCode,
            haystack: ['GB', 'IM', 'JE', 'GG'],
            strict: true,
        );
    }
}
