<?php

declare(strict_types=1);

namespace App\MapPoints;

use UnexpectedValueException;

/**
 * Map points as the frontend and the cache files have them: a list, whose first item says which kind of point it is.
 *
 * - `[1, latitude, longitude, external ID]`
 * - `[2, latitude, longitude, venue count, [NW latitude, NW longitude, SE latitude, SE longitude]]`
 */
final readonly class MapPointJson
{
    private const int TYPE_SINGLE = 1;

    private const int TYPE_CLUSTER = 2;

    private function __construct()
    {
    }

    /**
     * @return list<int|float|string|list<float>>
     */
    public static function encode(MapPoint $mapPoint): array
    {
        return match (true) {
            $mapPoint instanceof SinglePoint => [self::TYPE_SINGLE, $mapPoint->lat, $mapPoint->lng, $mapPoint->extId],
            $mapPoint instanceof ClusterPoint => [
                self::TYPE_CLUSTER,
                $mapPoint->lat,
                $mapPoint->lng,
                $mapPoint->count,
                [
                    $mapPoint->mapBounds->latMin,
                    $mapPoint->mapBounds->lngMin,
                    $mapPoint->mapBounds->latMax,
                    $mapPoint->mapBounds->lngMax,
                ],
            ],
        };
    }

    /**
     * The point decoded JSON holds. Throws UnexpectedValueException when it holds none, as only our own cache files are
     * read.
     */
    public static function decode(mixed $json): MapPoint
    {
        $type = self::item(json: $json, index: 0);
        $lat = self::number(self::item(json: $json, index: 1));
        $lng = self::number(self::item(json: $json, index: 2));
        $detail = self::item(json: $json, index: 3);

        if ($type === self::TYPE_SINGLE && is_string($detail) && $detail !== '') {
            return SinglePoint::of(
                lat: $lat,
                lng: $lng,
                extId: $detail,
            );
        }

        if ($type === self::TYPE_CLUSTER && is_int($detail) && $detail > 0) {
            return ClusterPoint::of(
                lat: $lat,
                lng: $lng,
                count: $detail,
                mapBounds: self::decodeBounds(self::item(json: $json, index: 4)),
            );
        }

        throw new UnexpectedValueException('Not a map point: ' . json_encode($json, JSON_PARTIAL_OUTPUT_ON_ERROR));
    }

    private static function decodeBounds(mixed $json): MapBounds
    {
        return MapBounds::of(
            latMin: self::number(self::item(json: $json, index: 0)),
            latMax: self::number(self::item(json: $json, index: 2)),
            lngMin: self::number(self::item(json: $json, index: 1)),
            lngMax: self::number(self::item(json: $json, index: 3)),
        );
    }

    private static function item(mixed $json, int $index): mixed
    {
        return is_array($json)
            ? $json[$index] ?? null
            : null;
    }

    private static function number(mixed $json): float
    {
        return is_int($json) || is_float($json)
            ? (float) $json
            : throw new UnexpectedValueException(
                'Not a number in a map point: ' . json_encode($json, JSON_PARTIAL_OUTPUT_ON_ERROR),
            );
    }
}
