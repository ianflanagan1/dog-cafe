<?php

declare(strict_types=1);

namespace App\Towns;

/**
 * A town as the cache holds it, in JSON.
 */
final readonly class TownJson
{
    private function __construct()
    {
    }

    /**
     * @return array<string, int|float|string>
     */
    public static function encode(Town $town): array
    {
        return [
            'id'             => $town->id,
            'name'           => $town->name,
            'name_url'       => $town->nameUrl,
            'name_url_lower' => $town->nameUrlLower,
            'name_search'    => $town->nameSearch,
            'county'         => $town->county,
            'venue_count'    => $town->venueCount,
            'lat'            => $town->lat,
            'lng'            => $town->lng,
        ];
    }

    /**
     * The town that decoded JSON holds, or null when it holds none, as an entry written by another version of the app may.
     */
    public static function decode(mixed $json): ?Town
    {
        if (!is_array($json)) {
            return null;
        }

        $id = $json['id'] ?? null;
        $name = self::text($json, 'name');
        $nameUrl = self::text($json, 'name_url');
        $nameUrlLower = self::text($json, 'name_url_lower');
        $nameSearch = self::text($json, 'name_search');
        $county = self::text($json, 'county');
        $venueCount = $json['venue_count'] ?? null;
        $lat = self::number($json, 'lat');
        $lng = self::number($json, 'lng');

        return is_int($id) && $id > 0 && is_int($venueCount)
            && $name !== null && $nameUrl !== null && $nameUrlLower !== null && $nameSearch !== null && $county !== null
            && $lat !== null && $lng !== null
            ? Town::of(
                id: $id,
                name: $name,
                nameUrl: $nameUrl,
                nameUrlLower: $nameUrlLower,
                nameSearch: $nameSearch,
                county: $county,
                venueCount: $venueCount,
                lat: $lat,
                lng: $lng,
            )
            : null;
    }

    /**
     * @param array<mixed> $json
     * @return ?non-empty-string
     */
    private static function text(array $json, string $field): ?string
    {
        $value = $json[$field] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * JSON has one kind of number, so 51.0 comes back as an integer.
     *
     * @param array<mixed> $json
     */
    private static function number(array $json, string $field): ?float
    {
        $value = $json[$field] ?? null;

        return is_int($value) || is_float($value) ? (float) $value : null;
    }
}
