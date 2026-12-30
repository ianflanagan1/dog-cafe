<?php

declare(strict_types=1);

namespace App\MapPoints;

use App\Framework\Errors\Error;
use App\Framework\Errors\ErrorCode;
use App\Framework\Support\StandardTypes;
use App\Input\InputErrors;
use App\Input\InputNumber;
use App\Venues\VenueFilters;
use IanFlanagan\PhpHttpServer\RequestFields;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpResultType\Value;
use IanFlanagan\PhpValueCollections\ImmutableList;

/**
 * Which part of the map a request asks for the venues of.
 *
 * @phpstan-import-type MapZoom from StandardTypes
 */
final readonly class MapQuery implements Value
{
    private const float HIGHEST_LATITUDE = 90.0;

    private const float HIGHEST_LONGITUDE = 180.0;

    private const int HIGHEST_ZOOM = 22;

    /**
     * @param MapZoom $zoom
     */
    private function __construct(
        public float $lat1,
        public float $lat2,
        public float $lng1,
        public float $lng2,
        public int $zoom,
        public VenueFilters $venueFilters,
    ) {
    }

    /**
     * What the fields ask for. Fails when a corner or the zoom is missing, or is nowhere on a map.
     *
     * @return Success<self>|Failure<InputErrors>
     */
    public static function parse(RequestFields $requestFields): Success|Failure
    {
        $lat1Result = self::degrees(
            requestFields: $requestFields,
            name: 'lat1',
            highest: self::HIGHEST_LATITUDE,
        );
        $lat2Result = self::degrees(
            requestFields: $requestFields,
            name: 'lat2',
            highest: self::HIGHEST_LATITUDE,
        );
        $lng1Result = self::degrees(
            requestFields: $requestFields,
            name: 'lng1',
            highest: self::HIGHEST_LONGITUDE,
        );
        $lng2Result = self::degrees(
            requestFields: $requestFields,
            name: 'lng2',
            highest: self::HIGHEST_LONGITUDE,
        );
        $zoomResult = self::zoom($requestFields);

        return $lat1Result instanceof Success
            && $lat2Result instanceof Success
            && $lng1Result instanceof Success
            && $lng2Result instanceof Success
            && $zoomResult instanceof Success
            ? Success::of(new self(
                lat1: $lat1Result->value,
                lat2: $lat2Result->value,
                lng1: $lng1Result->value,
                lng2: $lng2Result->value,
                zoom: $zoomResult->value,
                venueFilters: VenueFilters::in($requestFields),
            ))
            : Failure::of(InputErrors::among(ImmutableList::fromArray(
                [$lat1Result, $lat2Result, $lng1Result, $lng2Result, $zoomResult],
            )));
    }

    /**
     * @param float $highest The lowest is as far below zero
     * @return Success<float>|Failure<Error>
     */
    private static function degrees(RequestFields $requestFields, string $name, float $highest): Success|Failure
    {
        $text = $requestFields->first($name) ?? '';
        $number = InputNumber::decimal($text);

        return match (true) {
            $text === ''        => self::failure(ErrorCode::RequiredParameterMissing, ['field' => $name]),
            $number === null    => self::failure(ErrorCode::ParameterInvalidValue, ['field' => $name]),
            $number < -$highest => self::failure(
                errorCode: ErrorCode::ParameterTooSmall,
                placeholders: ['field' => $name, 'parameter' => -$highest],
            ),
            $number > $highest  => self::failure(
                errorCode: ErrorCode::ParameterTooLarge,
                placeholders: ['field' => $name, 'parameter' => $highest],
            ),
            default             => Success::of($number),
        };
    }

    /**
     * @return Success<MapZoom>|Failure<Error>
     */
    private static function zoom(RequestFields $requestFields): Success|Failure
    {
        $text = $requestFields->first('zoom') ?? '';
        $number = InputNumber::whole($text);

        return match (true) {
            $text === ''                  => self::failure(ErrorCode::RequiredParameterMissing, ['field' => 'zoom']),
            $number === null              => self::failure(ErrorCode::ParameterInvalidValue, ['field' => 'zoom']),
            $number < 0                   => self::failure(
                errorCode: ErrorCode::ParameterTooSmall,
                placeholders: ['field' => 'zoom', 'parameter' => 0],
            ),
            $number > self::HIGHEST_ZOOM  => self::failure(
                errorCode: ErrorCode::ParameterTooLarge,
                placeholders: ['field' => 'zoom', 'parameter' => self::HIGHEST_ZOOM],
            ),
            default                       => Success::of($number),
        };
    }

    /**
     * @param array<string, scalar> $placeholders
     * @return Failure<Error>
     */
    private static function failure(ErrorCode $errorCode, array $placeholders): Failure
    {
        return Failure::of(Error::of($errorCode, $placeholders));
    }
}
