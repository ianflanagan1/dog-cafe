<?php

declare(strict_types=1);

namespace App\Venues;

use App\Enums\VenueType;
use App\Framework\Support\Json;
use App\OpeningHours\OpenBetween;
use App\OpeningHours\OpeningHours;
use IanFlanagan\PhpValueCollections\ImmutableList;

/**
 * Venues as the cache holds them, in JSON.
 */
final readonly class VenueSummaryJson
{
    private function __construct()
    {
    }

    /**
     * @param ImmutableList<VenueSummary> $venues
     */
    public static function encode(ImmutableList $venues): string
    {
        return Json::of($venues->map(self::fields(...))->items);
    }

    /**
     * The venues in the JSON, or null when it holds no list of them, as an entry written by another version of the app may.
     *
     * @return ?ImmutableList<VenueSummary>
     */
    public static function decode(string $json): ?ImmutableList
    {
        $items = json_decode(
            json: $json,
            associative: null,
            flags: JSON_OBJECT_AS_ARRAY,
        );

        if (!is_array($items) || !array_is_list($items)) {
            return null;
        }

        $venues = [];

        foreach ($items as $item) {
            $venue = is_array($item) ? self::venue($item) : null;

            if (!$venue instanceof VenueSummary) {
                return null;
            }

            $venues[] = $venue;
        }

        return ImmutableList::fromArray($venues);
    }

    /**
     * @return array<string, mixed>
     */
    private static function fields(VenueSummary $venueSummary): array
    {
        $hours = [];

        foreach ($venueSummary->openingHours->byDay as $day => $openBetween) {
            $hours[] = ['day' => $day, 'opens' => $openBetween->opens, 'closes' => $openBetween->closes];
        }

        return [
            'ext_id' => $venueSummary->extId,
            'name'   => $venueSummary->name,
            'image'  => is_string($venueSummary->image) ? $venueSummary->image : null,
            'types'  => $venueSummary->types->map(static fn (VenueType $venueType): int => $venueType->value)->items,
            'hours'  => $hours,
        ];
    }

    /**
     * @param array<mixed> $item
     */
    private static function venue(array $item): ?VenueSummary
    {
        $extId = self::text($item, 'ext_id');
        $name = self::text($item, 'name');
        $types = self::types($item['types'] ?? null);
        $openingHours = self::openingHours($item['hours'] ?? null);

        return $extId !== null && $name !== null && $types instanceof ImmutableList && $openingHours instanceof OpeningHours
            ? VenueSummary::of(
                extId: $extId,
                name: $name,
                image: self::text($item, 'image') ?? NotRecorded::ForVenue,
                types: $types,
                openingHours: $openingHours,
            )
            : null;
    }

    /**
     * @return ?ImmutableList<VenueType>
     */
    private static function types(mixed $values): ?ImmutableList
    {
        if (!is_array($values)) {
            return null;
        }

        $types = [];

        foreach ($values as $value) {
            $type = is_int($value) ? VenueType::tryFrom($value) : null;

            if (!$type instanceof VenueType) {
                return null;
            }

            $types[] = $type;
        }

        return ImmutableList::fromArray($types);
    }

    private static function openingHours(mixed $values): ?OpeningHours
    {
        if (!is_array($values)) {
            return null;
        }

        $byDay = [];

        foreach ($values as $value) {
            $day = is_array($value) ? $value['day'] ?? null : null;
            $openBetween = is_array($value) ? self::openBetween($value) : null;

            if (!is_int($day) || $day < 0 || $day > 6 || !$openBetween instanceof OpenBetween) {
                return null;
            }

            $byDay[$day] = $openBetween;
        }

        return OpeningHours::of($byDay);
    }

    /**
     * @param array<mixed> $item
     */
    private static function openBetween(array $item): ?OpenBetween
    {
        $opens = self::text($item, 'opens');
        $closes = self::text($item, 'closes');

        return $opens !== null && $closes !== null
            ? OpenBetween::of($opens, $closes)
            : null;
    }

    /**
     * @param array<mixed> $item
     * @return ?non-empty-string
     */
    private static function text(array $item, string $field): ?string
    {
        $value = $item[$field] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }
}
