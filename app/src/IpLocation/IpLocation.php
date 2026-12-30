<?php

declare(strict_types=1);

namespace App\IpLocation;

use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpResultType\Value;

/**
 * Roughly where an IP address is.
 */
final readonly class IpLocation implements Value
{
    /**
     * @param non-empty-string $countryCode Two capital letters, such as GB
     */
    private function __construct(
        public string $countryCode,
        public float $lat,
        public float $lng,
    ) {
    }

    /**
     * The location in an answer of ip-api.com, https://ip-api.com/docs/api:json, which calls the longitude `lon`. Fails
     * when the answer lacks a part of it.
     *
     * @param array<mixed> $answer
     * @return Success<self>|Failure<IpLocationError>
     */
    public static function fromIpApi(array $answer): Success|Failure
    {
        $countryCode = $answer['countryCode'] ?? null;
        $lat = self::coordinate($answer['lat'] ?? null);
        $lng = self::coordinate($answer['lon'] ?? null);

        return is_string($countryCode) && $countryCode !== '' && $lat !== null && $lng !== null
            ? Success::of(new self(
                countryCode: $countryCode,
                lat: $lat,
                lng: $lng,
            ))
            : Failure::of(IpLocationError::Unknown);
    }

    /**
     * The number as a float, since JSON's whole numbers are decoded as integers. Null for anything but a finite number.
     */
    private static function coordinate(mixed $value): ?float
    {
        return (is_int($value) || is_float($value)) && is_finite((float) $value)
            ? (float) $value
            : null;
    }
}
