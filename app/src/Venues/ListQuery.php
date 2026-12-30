<?php

declare(strict_types=1);

namespace App\Venues;

use App\Enums\VenueOrderBy;
use App\Framework\Support\StandardTypes;
use App\Input\InputNumber;
use IanFlanagan\PhpHttpServer\RequestFields;
use IanFlanagan\PhpResultType\Value;

/**
 * Which page of a list of venues a request asks for.
 *
 * @phpstan-import-type PosInt from StandardTypes
 */
final readonly class ListQuery implements Value
{
    private const int FIRST_PAGE = 1;

    /**
     * @param PosInt $page
     */
    private function __construct(
        public int $page,
        public VenueFilters $venueFilters,
        public VenueOrderBy $venueOrderBy,
    ) {
    }

    /**
     * What the fields ask for. One that is missing or makes no sense has its default: the first page, in the smart order.
     */
    public static function in(RequestFields $requestFields): self
    {
        return new self(
            page: max(self::FIRST_PAGE, InputNumber::whole($requestFields->first('page') ?? '') ?? self::FIRST_PAGE),
            venueFilters: VenueFilters::in($requestFields),
            venueOrderBy: VenueOrderBy::tryFrom(
                InputNumber::whole($requestFields->first('order_by') ?? '') ?? VenueOrderBy::Smart->value,
            )
                ?? VenueOrderBy::Smart,
        );
    }
}
