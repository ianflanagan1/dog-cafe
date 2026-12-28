<?php

declare(strict_types=1);

namespace App\Http\FormRequests;

use App\Enums\OpeningFilter;
use App\Enums\VenueType;
use App\Framework\Http\FormRequest;

/**
 * @phpstan-type MapValidated array{
 *      types: list<VenueType>,
 *      open_now: OpeningFilter,
 * }
 */
final readonly class MapRequest extends FormRequest
{
    protected const array EXPECTED_INPUTS = [
        'types' => [
            'filter' => [
                'type' => FILTER_CALLBACK,
                'options'   => [VenueType::class, 'fromCommaSeparatedString'],
                'default'   => [],
            ],
        ],
        'open_now' => [
            'filter' => [
                'type' => FILTER_CALLBACK,
                'options'   => [OpeningFilter::class, 'whenPresent'],
                'default'   => OpeningFilter::AnyTime,
            ],
        ],
    ];
}
