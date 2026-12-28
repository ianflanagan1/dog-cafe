<?php

declare(strict_types=1);

namespace App\Http\DTOs;

use App\Enums\VenueType;
use App\Framework\Routing\RouteNotFoundException;
use App\Framework\Support\StandardTypes;
use App\Framework\Support\Url;
use App\Services\VenueRouteBuilderService;

/**
 * @phpstan-import-type PosInt from StandardTypes
 * @phpstan-import-type NonNegInt from StandardTypes
 */
final readonly class ListPageUrls
{
    /**
     * Immutable value object representing the canonical, previous, and next page URLs for a paginated venue listing.
     */
    public function __construct(
        public Url $canonical,
        public ?Url $prevPageUrl,
        public ?Url $nextPageUrl,
    ) {
    }

    /**
     * @param non-empty-string $base
     * @param NonNegInt $totalPages
     * @param PosInt $page
     * @param list<VenueType> $types
     * @param ?non-empty-string $townNameUrl
     */
    public static function from(
        string $base,
        int $totalPages,
        int $page,
        array $types,
        bool $openNow,
        ?string $townNameUrl,
    ): self {
        $canonical = VenueRouteBuilderService::build(
            $base,
            $totalPages,
            $page,
            $types,
            $openNow,
            $townNameUrl
        );

        if ($canonical === null) {
            throw new RouteNotFoundException();
        }

        $prev = VenueRouteBuilderService::build(
            $base,
            $totalPages,
            $page - 1,
            $types,
            $openNow,
            $townNameUrl
        );

        $next = VenueRouteBuilderService::build(
            $base,
            $totalPages,
            $page + 1,
            $types,
            $openNow,
            $townNameUrl
        );

        return new self(
            Url::from($canonical),
            $prev !== null ? Url::from($prev) : null,
            $next !== null ? Url::from($next) : null,
        );
    }
}
