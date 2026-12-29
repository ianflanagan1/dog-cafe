<?php

declare(strict_types=1);

namespace App\Venues;

use App\Enums\OpeningFilter;
use App\Enums\VenueType;
use IanFlanagan\PhpHttpServer\RequestFields;
use IanFlanagan\PhpResultType\Value;

/**
 * Which venues a visitor wants to see.
 */
final readonly class VenueFilters implements Value
{
    /**
     * @param list<VenueType> $types Every type when there are none
     */
    private function __construct(
        public array $types,
        public OpeningFilter $openingFilter,
    ) {
    }

    /**
     * What `types` and `open_now` ask for. Being there is enough for `open_now`, whatever its value.
     */
    public static function in(RequestFields $requestFields): self
    {
        return new self(
            types: VenueType::fromCommaSeparatedString($requestFields->first('types') ?? ''),
            openingFilter: $requestFields->first('open_now') === null ? OpeningFilter::AnyTime : OpeningFilter::OpenNow,
        );
    }
}
