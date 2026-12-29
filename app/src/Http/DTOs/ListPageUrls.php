<?php

declare(strict_types=1);

namespace App\Http\DTOs;

use App\Enums\OpeningFilter;
use App\Enums\VenueType;
use App\Framework\Routing\RouteNotFoundException;
use App\Framework\Support\BuiltUrl;
use App\Framework\Support\StandardTypes;
use App\Services\VenueRouteBuilderService;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;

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
        public SafeUrl $canonical,
        public ?SafeUrl $prevPageUrl,
        public ?SafeUrl $nextPageUrl,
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
        OpeningFilter $openingFilter,
        ?string $townNameUrl,
    ): self {
        $canonical = VenueRouteBuilderService::build(
            base: $base,
            totalPages: $totalPages,
            page: $page,
            types: $types,
            openingFilter: $openingFilter,
            town: $townNameUrl,
        );

        if ($canonical === null) {
            throw new RouteNotFoundException();
        }

        $prev = VenueRouteBuilderService::build(
            base: $base,
            totalPages: $totalPages,
            page: $page - 1,
            types: $types,
            openingFilter: $openingFilter,
            town: $townNameUrl,
        );

        $next = VenueRouteBuilderService::build(
            base: $base,
            totalPages: $totalPages,
            page: $page + 1,
            types: $types,
            openingFilter: $openingFilter,
            town: $townNameUrl,
        );

        return new self(
            canonical: BuiltUrl::of($canonical),
            prevPageUrl: $prev !== null ? BuiltUrl::of($prev) : null,
            nextPageUrl: $next !== null ? BuiltUrl::of($next) : null,
        );
    }
}
